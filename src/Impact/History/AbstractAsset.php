<?php

/**
 * -------------------------------------------------------------------------
 * Carbon plugin for GLPI
 *
 * @copyright Copyright (C) 2024-2025 Teclib' and contributors.
 * @copyright Copyright (C) 2024 by the carbon plugin team.
 * @license   https://www.gnu.org/licenses/gpl-3.0.txt GPLv3+
 * @link      https://github.com/pluginsGLPI/carbon
 *
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of Carbon plugin for GLPI.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 * -------------------------------------------------------------------------
 */

namespace GlpiPlugin\Carbon\Impact\History;

use CommonDBTM;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DBmysql;
use DBmysqlIterator;
use Exception;
use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Carbon\CarbonEmission;
use GlpiPlugin\Carbon\DataTracking\TrackedFloat;
use GlpiPlugin\Carbon\Engine\V1\EngineInterface;
use GlpiPlugin\Carbon\Source_Zone;
use GlpiPlugin\Carbon\Toolbox;
use GlpiPlugin\Carbon\UsageImpact;
use LogicException;
use Override;
use Safe\DateTime;
use Session;

abstract class AbstractAsset extends CommonDBTM implements AssetInterface
{
    protected static string $itemtype = '';
    protected static string $type_itemtype  = '';
    protected static string $model_itemtype = '';

    /** @var string Date interval to shift the end date relatively to the now */
    protected static string $date_end_shift = 'P1D';

    /** @var string Date interval to increment the next date to compute */
    protected static string $date_increment = 'P1D';

    /** @var int $limit maximum number of entries to build */
    protected int $limit = 0;

    /** @var bool tells if the batch evaluation must stop */
    protected bool $limit_reached = false;

    /** @var string $engine Name of the calculation engine */
    protected string $engine = 'GLPI Carbon';

    /** @var string $engine_version Version of the calculation engine */
    protected string $engine_version = PLUGIN_CARBON_VERSION;

    /**
     * Source zone of the asset being evaluated, read once for all its days (null when it has none)
     */
    private ?Source_Zone $source_zone = null;

    private bool $source_zone_loaded = false;

    /**
     * Get request in Query builder format to find evaluable items
     *
     * @param array $crit
     * @param bool $entity_restrict
     * @return array
     */
    abstract public function getEvaluableQuery(array $crit = [], bool $entity_restrict = true): array;

    #[Override]
    abstract public static function getEngine(CommonDBTM $item): EngineInterface;

    /**
     * Get the itemtype of the asset being historized
     * @return class-string<CommonDBTM>
     */
    public function getItemtype(): string
    {
        return static::$itemtype;
    }

    // /**
    //  * Is it possible to historize carbon emissions for the item
    //  * @param int $id : ID of the item to examinate
    //  *
    //  * @return bool
    //  */
    // public function canHistorize(int $id): bool
    // {
    //     /** @var DBmysql $DB */
    //     global $DB;

    //     $request = $this->getEvaluableQuery();
    //     $request['WHERE'][static::$itemtype::getTableField('id')] = $id;

    //     $iterator = $DB->request($request);

    //     return $iterator->count() > 0;
    // }

    #[Override]
    public function setLimit(int $limit)
    {
        $this->limit = $limit;
    }

    /**
     * Get an iterator of items to evaluate
     *
     * @param array $crit criterias
     * @return DBmysqlIterator
     */
    #[Override]
    public function getItemsToEvaluate(array $crit = []): DBmysqlIterator
    {
        /** @var DBmysql $DB */
        global $DB;

        $itemtype = static::$itemtype;
        if ($itemtype === '') {
            throw new LogicException('Itemtype not set');
        }
        if (!is_subclass_of($itemtype, CommonDBTM::class)) {
            throw new LogicException('Itemtype does not inherits from ' . CommonDBTM::class);
        }
        $iterator = $DB->request($this->getEvaluableQuery($crit, false));

        return $iterator;
    }

    /**
     * Start the historization of all items
     *
     * @return int count of entries generated
     */
    #[Override]
    public function evaluateItems(DBmysqlIterator $iterator): int
    {
        /** @var int $count count of successfully evaluated assets */
        $count = 0;
        foreach ($iterator as $row) {
            $count += $this->evaluateItem($row['id']);
            if ($this->limit_reached) {
                break;
            }
        }

        return $count;
    }

    /**
     * Historize environmental impact data of an asset
     * Days interval is [$start_date, $end_date[
     *
     * @param int      $id
     * @param DateTime $start_date First date to compute (if not set, use the latest date found in DB)
     * @param DateTime $end_date   Last date to compute (if not set use now - 1 day)
     * @return int     count of generated entries
     */
    public function evaluateItem(int $id, ?DateTime $start_date = null, ?DateTime $end_date = null): int
    {
        $itemtype = static::$itemtype;
        $item = $itemtype::getById($id);
        if ($item === false) {
            return 0;
        }

        // Determine first date to compute. May be modified by available intensity data
        $resume_date = $this->getStartDate($id);
        if ($resume_date === null) {
            return 0;
        }
        // Days are stored at midnight: a start date with a time would make the first day look missing on every run
        $start_date = DateTime::createFromInterface(max($start_date, $resume_date))->setTime(0, 0, 0, 0);

        // Determine the last date to compute
        $last_available_date = $this->getStopDate($id);
        $end_date ??= $last_available_date ?? (new DateTime('now'))->sub(new DateInterval(self::$date_end_shift));

        $engine = static::getEngine($item);
        $this->source_zone = null;
        $this->source_zone_loaded = false;

        $count = 0;
        $carbon_emission = new CarbonEmission();
        $gaps = $carbon_emission->findGaps($itemtype, $id, $start_date, $end_date);

        /**
         * Huge quantity of SQL queries will be executed
         * We NEED to check memory usage to avoid running out of memory
         * @see DBmysql::doQuery()
         */
        $memory_limit = Toolbox::getMemoryLimit();

        foreach ($gaps as $gap) {
            // $date_cursor = DateTime::createFromFormat('U', $gap['start']);
            // $date_cursor->setTimezone(new DateTimeZone($timezone));
            // $date_cursor->setTime(0, 0, 0, 0);
            // $end_date = DateTime::createFromFormat('U', $gap['end']);
            // $end_date->setTimezone(new DateTimeZone($timezone));
            $date_cursor = DateTime::createFromFormat('Y-m-d H:i:s', $gap['start'])->setTime(0, 0, 0, 0);
            $end_date    = DateTime::createFromFormat('Y-m-d H:i:s', $gap['end'])->setTime(0, 0, 0, 0);
            while ($date_cursor < $end_date) {
                if ($memory_limit && $memory_limit < memory_get_usage()) {
                    // 8 MB memory left, emergency exit
                    $this->limit_reached = true;
                    break 2;
                }
                $success = $this->evaluateItemPerDay($item, $engine, $date_cursor);
                if ($success) {
                    $count++;
                    if ($this->limit !== 0 && $count >= $this->limit) {
                        $this->limit_reached = true;
                        break 2;
                    }
                }
                $date_cursor = $date_cursor->add(new DateInterval(static::$date_increment));
            }
        }

        return $count;
    }

    /**
     * Evaluate usage carbon emission for a single day
     *
     * @param CommonDBTM $item item to evaluate
     * @param EngineInterface $engine Calculation engine to use
     * @param DateTime $day Day to calculate
     * @return bool
     */
    protected function evaluateItemPerDay(CommonDBTM $item, EngineInterface $engine, DateTimeInterface $day): bool
    {
        /** @var DBmysql $DB */
        global $DB;

        $energy = $engine->getEnergyPerDay($day);
        if (!$this->source_zone_loaded) {
            $source_zone = new Source_Zone();
            $this->source_zone = $source_zone->getFromDbByItem($item) ? $source_zone : null;
            $this->source_zone_loaded = true;
        }
        $source_zone = $this->source_zone;
        if ($source_zone === null) {
            return false;
        }
        // $zone = new Zone();

        // if ($zone->getByAsset($item) === false) {
        // return false;
        // }

        $emission = new TrackedFloat(0, $energy);
        if ($energy->getValue() !== 0) {
            $emission = $engine->getCarbonEmissionPerDay($day, $source_zone);
            if ($emission === null) {
                return false;
            }
        }

        $type_fk = static::$type_itemtype::getForeignKeyField();
        $model_fk = static::$model_itemtype::getForeignKeyField();
        // Direct insert: CommonDBTM::add() would reload the asset and reread the row for every computed day
        return $DB->insert(CarbonEmission::getTable(), [
            'itemtype'          => $item->getType(),
            'items_id'          => $item->getID(),
            'engine'            => $this->engine,
            'engine_version'    => $this->engine_version,
            'entities_id'       => $item->fields['entities_id'],
            'types_id'          => $item->fields[$type_fk],
            'models_id'         => $item->fields[$model_fk],
            'locations_id'      => $item->fields['locations_id'],
            'date'              => $day->format('Y-m-d H:i:s'),
            'energy_per_day'    => $energy->getValue(),
            'energy_quality'    => $energy->getLowestSource(),
            'emission_per_day'  => $emission->getValue(),
            'emission_quality'  => $emission->getLowestSource(),
            'date_mod'          => $_SESSION['glpi_currenttime'],
        ]);
    }

    /**
     * Find the date where daily computation must start
     *
     * @param int $id
     * @return DateTimeImmutable|null
     */
    protected function getStartDate(int $id): ?DateTimeImmutable
    {
        // Find the date the asset entered in the inventory
        return $this->getInventoryIncomingDate($id);
    }

    /**
     * Find the most accurate date to determine the first use of an asset
     *
     * @param int $id id of the asset to examinate
     * @return DateTimeImmutable|null
     */
    protected function getInventoryIncomingDate(int $id): ?DateTimeImmutable
    {
        $toolbox = new Toolbox();
        $inventory_date = $toolbox->getOldestAssetDate([
            'itemtype' => static::$itemtype,
            getTableForItemType(static::$itemtype) . '.id' => $id,
        ]);

        return $inventory_date;
    }

    /**
     * Find the most accurate date to determine the end of use of an asset
     *
     * @param int $id
     * @return DateTimeImmutable|null
     */
    protected function getInventoryExitDate(int $id): ?DateTimeImmutable
    {
        $toolbox = new Toolbox();
        $inventory_date = $toolbox->getLatestAssetDate([
            'itemtype' => static::$itemtype,
            getTableForItemType(static::$itemtype) . '.id' => $id,
        ]);

        return $inventory_date;
    }

    /**
     * Find the date where daily computation must stop
     *
     * @param int $id
     * @return DateTimeImmutable|null
     */
    protected function getStopDate(int $id): ?DateTimeImmutable
    {
        return $this->getInventoryExitDate($id);
    }

    /**
     * Ddelete all calculated usage impact for an asset
     *
     * @param int $items_id
     * @return bool
     */
    public function resetForItem(int $items_id): bool
    {
        /** @var DBmysql $DB */
        global $DB;

        // fast remove, do not use CommonDBTM::delete()
        return $DB->delete(
            CarbonEmission::getTable(),
            [
                'itemtype' => static::getItemtype(),
                'items_id' => $items_id,
            ]
        );
    }

    /**
     * Calculate usage impact of an asset
     *
     * @param int $items_id
     * @return bool
     */
    public function calculateImpact(int $items_id): bool
    {
        try {
            $calculated = $this->evaluateItem($items_id);
        } catch (Exception $e) {
            trigger_error($e->getMessage(), E_USER_WARNING);
            Session::addMessageAfterRedirect(
                __('Error while calculating impact', 'carbon'),
                false,
                ERROR
            );
            return false;
        }
        if ($calculated === 0) {
            Session::addMessageAfterRedirect(
                sprintf(__('Nothing to calculate', 'carbon'), $calculated),
            );
            return true;
        }

        Session::addMessageAfterRedirect(
            sprintf(__('%d entries calculated', 'carbon'), $calculated),
        );
        return true;
    }

    #[Override]
    public static function showHistorizableDiagnosis(CommonDBTM $item)
    {
        $status = static::getHistorizableDiagnosis($item);
        $usage_impact = new UsageImpact();
        $usage_impact->getFromDBByCrit([
            'itemtype' => $item::getType(),
            'items_id' => $item->getID(),
        ]);
        TemplateRenderer::getInstance()->display('@carbon/history/status-item.html.twig', [
            'has_status' => ($status !== null),
            'status' => $status,
        ]);
    }
}
