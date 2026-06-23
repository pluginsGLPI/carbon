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

namespace GlpiPlugin\Carbon\Command\Tests;

use DbMysql;
use GlpiPlugin\Carbon\CarbonIntensity;
use GlpiPlugin\Carbon\Command\UpdateEmberDataCommand;
use GlpiPlugin\Carbon\Source;
use GlpiPlugin\Carbon\Tests\DbTestCase;
use GlpiPlugin\Carbon\Zone;
use PHPUnit\Framework\Attributes\CoversClass;
use ZipArchive;

#[CoversClass(UpdateEmberDataCommand::class)]
class UpdateEmberDataCommandTest extends DbTestCase
{
    public function testImportFromZipCreatesRecords(): void
    {
        /** @var DbMysql $DB  */
        global $DB;

        // Prepare a fixture carbon-intensity CSV
        $tmp = GLPI_TMP_DIR;
        $zip_path = $tmp . '/test_carbon_' . uniqid() . '.zip';
        $csvName = 'carbon-intensity-electricity.csv';
        $csvContent = implode("\n", [
            'Entity,Code,Year,Carbon intensity of electricity - gCO2/kWh',
            'France,FR,2020,50.5',
            'Quebec,QC,2019,30.2',
        ]) . "\n";

        // Build the fixture ZIP archive from the CSV
        $zip = new ZipArchive();
        $res = $zip->open($zip_path, ZipArchive::CREATE);
        $this->assertTrue($res, 'Unable to create test ZIP');
        $zip->addFromString($csvName, $csvContent);
        $zip->close();

        // Instantiate the command and call private methods via reflection
        $command = new UpdateEmberDataCommand();
        $extractedCsv = $this->callPrivateMethod($command, 'extractCsvFromZip', $zip_path);
        $this->assertFileExists($extractedCsv, 'CSV was not extracted');
        $this->callPrivateMethod($command, 'importCsvData', $extractedCsv);

        // Verify data was inserted/updated in DB
        $table = getTableForItemType(CarbonIntensity::class);

        $source = $this->getItem(Source::class, [
            'name' => 'Ember - Energy Institute',
        ]);
        $zone = $this->getItem(Zone::class, [
            'name' => 'France',
        ]);
        $row = $DB->request(['FROM' => $table, 'WHERE' => [
            'date' => '2020-01-01 00:00:00',
            getForeignKeyFieldForItemType(Source::class) => $source->getID(),
            getForeignKeyFieldForItemType(Zone::class)   => $zone->getID(),

        ]])->current();
        $this->assertNotNull($row, 'Expected carbon intensity row for 2020 not found');
        $this->assertEquals('50.5', (string) $row['intensity']);

        // Cleanup
        if (file_exists($zip_path)) {
            unlink($zip_path);
        }
        if (file_exists($extractedCsv)) {
            unlink($extractedCsv);
        }
    }
}
