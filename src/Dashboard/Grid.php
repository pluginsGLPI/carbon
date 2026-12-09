<?php

/**
 * -------------------------------------------------------------------------
 * Carbon plugin for GLPI
 *
 * @copyright Copyright (C) 2024-2025 Teclib' and contributors.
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

namespace GlpiPlugin\Carbon\Dashboard;

use Computer;
use Glpi\Dashboard\Dashboard;
use Glpi\Dashboard\Filter;
use GlpiPlugin\Carbon\Config;
use GlpiPlugin\Carbon\Impact\Type;
use JsonException;
use Plugin;
use Safe\Exceptions\FilesystemException;
use Session;

use function Safe\file_get_contents;
use function Safe\json_decode;

/**
 * @phpstan-import-type DashboardConfigDescription from Dashboard
 */
class Grid
{
    /**
     * Get the description of additional cards
     *
     * @param null|array $cards existing types
     * @return array
     */
    public static function getDashboardCards(?array $cards = null): array
    {
        $cards ??= [];
        $group = __('Carbon', 'carbon');
        // Data completeness diagnosis
        foreach (PLUGIN_CARBON_TYPES as $itemtype) {
            $type_name = strtolower($itemtype::getTypeName(Session::getPluralNumber()));
            $itemtype_key = strtolower($itemtype);
            $card_complete_key = 'plugin_carbon_complete_' . $itemtype_key;
            $card_incomplete_key = 'plugin_carbon_incomplete_' . $itemtype_key;
            $card_incomplete_ratio_key = $card_incomplete_key . '_ratio';
            $cards += [
                $card_complete_key => [
                    'widgettype'   => ['bigNumber'],
                    'group'        => $group,
                    'label'        => sprintf(__('Handled %s', 'carbon'), $type_name),
                    'provider'     => Provider::class . '::getHandledAssetCount',
                    'args'         => [
                        'itemtype' => $itemtype,
                        'handled'  => true,
                    ],
                    'filter'       => Filter::getAppliableFilters(getTableForItemtype($itemtype)),
                ],
                $card_incomplete_key => [
                    'widgettype'   => ['bigNumber'],
                    'group'        => $group,
                    'label'        => sprintf(__('Unhandled %s', 'carbon'), $type_name),
                    'provider'     => Provider::class . '::getHandledAssetCount',
                    'args'         => [
                        'itemtype' => $itemtype,
                        'handled'  => false,
                    ],
                    'filter'       => Filter::getAppliableFilters(getTableForItemtype($itemtype)),
                ],
                $card_incomplete_ratio_key => [
                    'widgettype'   => ['unhandled_' . $itemtype . '_ratio'],
                    'group'        => $group,
                    'label'        => sprintf(__('Unhandled %s ratio', 'carbon'), $type_name),
                    'provider'     => Provider::class . '::getHandledAssetsCounts',
                    'args'         => [
                        'itemtypes' => $itemtype,
                    ],
                    'filter'       => Filter::getAppliableFilters(getTableForItemtype($itemtype)),
                ],
            ];
        }

        $cards += [
            // Usage impact
            'plugin_carbon_usage_carbon_emission_ytd' => [
                'widgettype'   => ['usage_carbon_emission_ytd'],
                'group'        => $group,
                'label'        => __('Usage carbon emission year to date', 'carbon'),
                'provider'     => Provider::class . '::getUsageCarbonEmissionYearToDate',
            ],
            'plugin_carbon_usage_carbon_emission_two_last_months' => [
                'widgettype'   => ['total_usage_carbon_emission_two_last_months'],
                'group'        => $group,
                'label'        => __('Monthly carbon emission', 'carbon'),
                'provider'     => Provider::class . '::getUsageCarbonEmissionlastTwoMonths',
                'args'         => [
                    'crit'        => [],
                ],
            ],
            'plugin_carbon_usage_carbon_emissions_graph' => [
                'widgettype'   => ['usage_gwp_monthly'],
                'group'        => $group,
                'label'        => __('Usage global warming potential chart', 'carbon'),
                'provider'     => Provider::class . '::getUsageCarbonEmissionPerMonth',
                'args'         => [
                    'crit'        => [],
                ],
            ],
            'plugin_carbon_biggest_gwp_per_model' => [
                'widgettype'   => ['most_gwp_impacting_computer_models'],
                'group'        => $group,
                'label'        => __('Biggest monthly averaged carbon emission per model', 'carbon'),
                'provider'     => Provider::class . '::getSumUsageEmissionsPerModel',
            ],
        ];

        $impact_types = Type::getImpactTypes();
        foreach ($impact_types as $impact_type) {
            // Embodied impact
            $key = "plugin_carbon_embodied_{$impact_type}_impact";
            if (isset($cards[$key])) {
                trigger_error("The card $key already exists", E_USER_WARNING);
            }
            $cards[$key] = [
                'widgettype'   => ['bigNumber','impact_criteria_number'],
                'group'        => $group,
                'label'        => Type::getEmbodiedImpactLabel($impact_type),
                'provider'     => Provider::class . '::getImpactOfEmbodiedCriteria',
                'args'     => [
                    'impact_type' => $impact_type,
                ],
            ];

            // Usage impact
            $key = "plugin_carbon_usage_{$impact_type}_impact";
            if (isset($cards[$key])) {
                trigger_error("The card $key already exists", E_USER_WARNING);
            }
            $cards[$key] = [
                'widgettype'   => ['bigNumber','impact_criteria_number'],
                'group'        => $group,
                'label'        => Type::getUsageImpactLabel($impact_type),
                'provider'     => Provider::class . '::getImpactOfUsageCriteria',
                'args'     => [
                    'impact_type' => $impact_type,
                ],
            ];

            // Embodied + Usage
            $key = "plugin_carbon_all_scopes_{$impact_type}_impact";
            if (isset($cards[$key])) {
                trigger_error("The card $key already exists", E_USER_WARNING);
            }
            $cards[$key] = [
                'widgettype'   => ['bigNumber','impact_criteria_number'],
                'group'        => $group,
                'label'        => Type::getEmbodiedAndUsageImpactLabel($impact_type),
                'provider'     => Provider::class . '::getImpactOfEmbodiedAndUsageCriteria',
                'args'     => [
                    'impact_type' => $impact_type,
                ],
            ];
        }

        // Informational content
        $cards += [
            'plugin_carbon_information_video' => [
                'widgettype'   => ['information_video'],
                'group'        => $group,
                'label'        => __('Environmental impact information video', 'carbon'),
            ],
            'plugin_carbon_methodology_information' => [
                'widgettype'   => ['methodology_information'],
                'group'        => $group,
                'label'        => __('Environmental impact methodology information', 'carbon'),
            ],
        ];

        // Common cards
        $group = __('Carbon', 'carbon');
        $cards += [
            'plugin_carbon_assets_completeness_ratio' => [
                'widgettype'   => ['radar', 'multipleNumber'],
                'group'        => $group,
                'label'        => __('Handled assets ratio', 'carbon'),
                'provider'     => Provider::class . '::getHandledAssetsRatio',
                'args'         => [
                    'itemtypes'   => PLUGIN_CARBON_TYPES,
                ],
            ],
            'plugin_carbon_assets_completeness' => [
                'widgettype' => ['stackedbars'],
                'group'      => $group,
                'label'      => __('Handled assets count', 'carbon'),
                'provider'   => Provider::class . '::getHandledAssetsCounts',
            ],
        ];

        if (Config::isDemoMode()) {
            // Use demo providers
            foreach ($cards as &$card) {
                if (!isset($card['provider'])) {
                    continue;
                }
                $card['provider'] = str_replace(Provider::class, DemoProvider::class, $card['provider']);
            }
        }

        return $cards;
    }

    /**
     * Return default dashboards data.
     *
     * @return DashboardConfigDescription
     */
    public static function getDefaults(?array $defaults = null): ?array
    {
        $cards_path = Plugin::getPhpDir('carbon') . '/install/data/report_dashboard.json';
        try {
            $cards = file_get_contents($cards_path);
        } catch (FilesystemException $e) {
            return $defaults;
        }
        try {
            $cards = json_decode($cards, true);
        } catch (JsonException $e) {
            return $defaults;
        }

        $defaults[] = [
            'key' => 'plugin_carbon_board',
            'name' => __('Environmental impact', 'carbon'),
            'context' => 'mini_core',
            'items' => $cards,
        ];
        return $defaults;
    }
}
