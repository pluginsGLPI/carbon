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

namespace GlpiPlugin\Carbon\Tests;

use DBmysql;
use GlpiPlugin\Carbon\Install;
use Migration;

use function Safe\json_decode;
use function Safe\json_encode;

class migration_to_1_4_1_Test extends DbTestCase
{
    public function test_update_handled_ratio_card()
    {
        /** @var DBmysql $DB */
        global $DB;

        require_once(__DIR__ . '/../../install/Install.php');

        $DB->insert('glpi_dashboards_dashboards', [
            'key'  => 'plugin_carbon_migration_test',
            'name' => 'plugin_carbon_migration_test',
        ]);
        $dashboard_id = $DB->insertId();
        $cards = [
            'radar_card' => [
                'card_id' => 'plugin_carbon_assets_completeness_ratio',
                'widgettype' => 'apex_radar',
            ],
            'number_card' => [
                'card_id' => 'plugin_carbon_assets_completeness_ratio',
                'widgettype' => 'multipleNumber',
            ],
            'other_card' => [
                'card_id' => 'plugin_carbon_assets_completeness',
                'widgettype' => 'apex_radar',
            ],
        ];
        $ids = [];
        foreach ($cards as $key => $card) {
            $DB->insert('glpi_dashboards_items', [
                'dashboards_dashboards_id' => $dashboard_id,
                'gridstack_id' => $card['card_id'] . '_' . $key,
                'card_id'      => $card['card_id'],
                'card_options' => json_encode(['color' => '#FAFAFA', 'widgettype' => $card['widgettype']]),
            ]);
            $ids[$key] = $DB->insertId();
        }

        $install = new Install(new Migration('1.4.1'));
        $migrations = $install->getMigrationsToDo('1.4.0');
        $install->upgradeOneVersion(key($migrations), current($migrations));

        $expected = [
            'radar_card'  => 'radar',
            'number_card' => 'multipleNumber',
            'other_card'  => 'apex_radar',
        ];
        foreach ($expected as $key => $widgettype) {
            $row = $DB->request([
                'FROM'  => 'glpi_dashboards_items',
                'WHERE' => ['id' => $ids[$key]],
            ])->current();
            $card_options = json_decode($row['card_options'], true);
            $this->assertSame($widgettype, $card_options['widgettype']);
            $this->assertSame('#FAFAFA', $card_options['color']);
        }
    }

    public function test_migrate_all_cards()
    {
        /** @var DBmysql $DB */
        global $DB;

        require_once __DIR__ . '/../../install/Install.php';

        $DB->insert('glpi_dashboards_dashboards', [
            'key'  => 'plugin_carbon_migration_all_cards_test',
            'name' => 'plugin_carbon_migration_all_cards_test',
        ]);
        $dashboard_id = $DB->insertId();
        $original_items = [];
        foreach ($this->migration_fixture as $item) {
            $item['dashboards_dashboards_id'] = $dashboard_id;
            $item['card_options'] = '[]';
            $DB->insert('glpi_dashboards_items', $item);
            $item['id'] = $DB->insertId();
            $original_items[$item['id']] = $item;
        }

        $install = new Install(new Migration('1.4.1'));
        $migrations = $install->getMigrationsToDo('1.4.0');
        $install->upgradeOneVersion(key($migrations), current($migrations));

        $result = $DB->request([
            'FROM'  => 'glpi_dashboards_items',
            'WHERE' => ['dashboards_dashboards_id' => $dashboard_id],
        ]);
        foreach ($result as $row) {
            $original_card_id = $original_items[$row['id']]['card_id'];
            $expected_card_id = $this->expected_migration_result[$original_card_id];
            $this->assertSame($expected_card_id, $row['card_id'], "Card ID mismatch for item ID {$row['id']}");
        }
    }

    private array $migration_fixture =  [
        [
            'gridstack_id' => 'plugin_carbon_incomplete_ordinateurs_ratio_c0cd32a5-1695-4076-bacd-c8b3b246dcf1',
            'card_id' => 'plugin_carbon_incomplete_ordinateurs_ratio',
            'x' => 1,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_incomplete_moniteurs_ratio_c662b770-343a-41e6-9dde-40e52355e237',
            'card_id' => 'plugin_carbon_incomplete_moniteurs_ratio',
            'x' => 2,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_incomplete_matériels réseau_ratio_9ffd983a-861e-457f-b612-884fb6d4df64',
            'card_id' => 'plugin_carbon_incomplete_matériels réseau_ratio',
            'x' => 3,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_carbon_emission_ytd_10718cd0-e116-4bf0-bbf7-b5f06eb5d77b',
            'card_id' => 'plugin_carbon_report_usage_carbon_emission_ytd',
            'x' => 4,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_carbon_emission_two_last_months_03fa9295-35a8-483f-b68a-a4700576ae1d',
            'card_id' => 'plugin_carbon_report_usage_carbon_emission_two_last_months',
            'x' => 5,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_carbon_emissions_graph_fc0c341c-f5a5-4f33-a0c3-1b883ac0d368',
            'card_id' => 'plugin_carbon_report_usage_carbon_emissions_graph',
            'x' => 6,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_biggest_gwp_per_model_b33dcc3f-1936-4046-a776-ac7b279a9d41',
            'card_id' => 'plugin_carbon_report_biggest_gwp_per_model',
            'x' => 7,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_gwp_impact_d52a799a-e644-4831-9819-42b223b9857a',
            'card_id' => 'plugin_carbon_report_embodied_gwp_impact',
            'x' => 8,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_gwp_impact_d7bc8dce-7a7b-4af3-9f77-49b410701dd8',
            'card_id' => 'plugin_carbon_report_usage_gwp_impact',
            'x' => 9,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_gwp_impact_515b26b6-0475-4987-8899-221b663ee511',
            'card_id' => 'plugin_carbon_all_scopes_gwp_impact',
            'x' => 10,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_adp_impact_b7ff9631-eb19-4dd6-80ae-f5b578ca3eaa',
            'card_id' => 'plugin_carbon_report_embodied_adp_impact',
            'x' => 11,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_adp_impact_bd1bdc5f-18e1-417d-9130-dba671516702',
            'card_id' => 'plugin_carbon_report_usage_adp_impact',
            'x' => 12,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_adp_impact_c29130b9-1c5c-46d4-b5d6-013bc5e91e1d',
            'card_id' => 'plugin_carbon_all_scopes_adp_impact',
            'x' => 13,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_pe_impact_5b39e92c-264b-4aaa-b6a1-ff5371cc974a',
            'card_id' => 'plugin_carbon_report_embodied_pe_impact',
            'x' => 14,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_pe_impact_46d757dd-0a50-46ce-b1a8-f7d7ff44ac22',
            'card_id' => 'plugin_carbon_report_usage_pe_impact',
            'x' => 15,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_pe_impact_cecbe921-db7e-4eef-8ee0-8893a2644e9f',
            'card_id' => 'plugin_carbon_all_scopes_pe_impact',
            'x' => 16,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_gwppb_impact_cd79a9e9-2430-4dad-a745-ef030b97acd4',
            'card_id' => 'plugin_carbon_report_embodied_gwppb_impact',
            'x' => 17,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_gwppb_impact_e6cca1e1-2d68-4e49-b038-f03d17298b3d',
            'card_id' => 'plugin_carbon_report_usage_gwppb_impact',
            'x' => 18,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_gwppb_impact_cdd3c4a4-6ab4-46d7-9d5a-7b203a9a03a8',
            'card_id' => 'plugin_carbon_all_scopes_gwppb_impact',
            'x' => 19,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_gwppf_impact_160b377a-f887-4dff-b026-acc702ce06a9',
            'card_id' => 'plugin_carbon_report_embodied_gwppf_impact',
            'x' => 20,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_gwppf_impact_28b9c8b4-4933-47c3-8f02-7ef811b4404d',
            'card_id' => 'plugin_carbon_report_usage_gwppf_impact',
            'x' => 21,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_gwppf_impact_1ca0be13-4391-448d-a5cf-d45f18a0c5c6',
            'card_id' => 'plugin_carbon_all_scopes_gwppf_impact',
            'x' => 22,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_gwpplu_impact_19b877fb-aa1e-495e-8ae7-958e1489dd9e',
            'card_id' => 'plugin_carbon_report_embodied_gwpplu_impact',
            'x' => 23,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_gwpplu_impact_b5e00d1a-4a0b-4429-914f-d9efa6d2af1e',
            'card_id' => 'plugin_carbon_report_usage_gwpplu_impact',
            'x' => 24,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_gwpplu_impact_4efbf3cf-588c-449e-aa67-2e9acd21220f',
            'card_id' => 'plugin_carbon_all_scopes_gwpplu_impact',
            'x' => 25,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_ir_impact_ea849b6b-ffa5-495f-bdb7-05f93ddef137',
            'card_id' => 'plugin_carbon_report_embodied_ir_impact',
            'x' => 26,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_ir_impact_ea594e6c-822c-41af-a82d-ab60935b5189',
            'card_id' => 'plugin_carbon_report_usage_ir_impact',
            'x' => 27,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_ir_impact_5f239117-19e0-430b-8825-34aadce5342e',
            'card_id' => 'plugin_carbon_all_scopes_ir_impact',
            'x' => 28,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_lu_impact_e12eca47-a21b-474a-b21c-c22fdcd5794e',
            'card_id' => 'plugin_carbon_report_embodied_lu_impact',
            'x' => 29,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_lu_impact_6d1d6801-12eb-4e25-a243-caf407534c39',
            'card_id' => 'plugin_carbon_report_usage_lu_impact',
            'x' => 30,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_lu_impact_561a1bf8-2779-4bd6-b2f6-5419b8338703',
            'card_id' => 'plugin_carbon_all_scopes_lu_impact',
            'x' => 31,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_odp_impact_00d1ae73-6662-47fd-aad5-f5efc4aae64c',
            'card_id' => 'plugin_carbon_report_embodied_odp_impact',
            'x' => 32,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_odp_impact_b84d11f0-672e-4db2-aece-a65d48cde158',
            'card_id' => 'plugin_carbon_report_usage_odp_impact',
            'x' => 33,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_odp_impact_3a5b2907-9377-467c-bf3f-e3a59eadb1cc',
            'card_id' => 'plugin_carbon_all_scopes_odp_impact',
            'x' => 34,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_pm_impact_d050401a-d325-4a28-95ed-4e699bbe1be9',
            'card_id' => 'plugin_carbon_report_embodied_pm_impact',
            'x' => 35,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_pm_impact_94e98fd7-e86b-4527-87ef-92b41c922181',
            'card_id' => 'plugin_carbon_report_usage_pm_impact',
            'x' => 36,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_pm_impact_35c22822-407c-4b96-b046-7d4224342736',
            'card_id' => 'plugin_carbon_all_scopes_pm_impact',
            'x' => 37,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_pocp_impact_2a1af25c-edf1-45e9-9468-50e780aa9db4',
            'card_id' => 'plugin_carbon_report_embodied_pocp_impact',
            'x' => 38,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_pocp_impact_6480b72e-5683-4c8c-a877-651054ea58cb',
            'card_id' => 'plugin_carbon_report_usage_pocp_impact',
            'x' => 39,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_pocp_impact_c555f050-6f58-4450-8ddb-ac17701723e2',
            'card_id' => 'plugin_carbon_all_scopes_pocp_impact',
            'x' => 40,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_wu_impact_73b3db3c-c2e0-495f-a4c0-b1076d4bbfff',
            'card_id' => 'plugin_carbon_report_embodied_wu_impact',
            'x' => 41,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_wu_impact_76d28b87-af25-49eb-8486-7c4e16695052',
            'card_id' => 'plugin_carbon_report_usage_wu_impact',
            'x' => 42,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_wu_impact_5bf83db6-9aec-47b0-b6db-7b43917eb94f',
            'card_id' => 'plugin_carbon_all_scopes_wu_impact',
            'x' => 43,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_mips_impact_2322081f-0405-4b7c-af10-9012a3d7298e',
            'card_id' => 'plugin_carbon_report_embodied_mips_impact',
            'x' => 44,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_mips_impact_3c594876-4425-4931-af3c-36d45db19fd6',
            'card_id' => 'plugin_carbon_report_usage_mips_impact',
            'x' => 45,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_mips_impact_61379bbb-156f-4c59-aeb5-a176af9aa7aa',
            'card_id' => 'plugin_carbon_all_scopes_mips_impact',
            'x' => 46,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_adpe_impact_33a8d54f-04ca-4723-9f26-5effc3658cd2',
            'card_id' => 'plugin_carbon_report_embodied_adpe_impact',
            'x' => 47,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_adpe_impact_1a3447a3-bbcd-4f99-a3a3-6559e8d5f68a',
            'card_id' => 'plugin_carbon_report_usage_adpe_impact',
            'x' => 48,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_adpe_impact_bed8e3c2-fe94-4232-86f1-71f05aa195d3',
            'card_id' => 'plugin_carbon_all_scopes_adpe_impact',
            'x' => 49,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_adpf_impact_170d851c-e400-41a9-a7e2-e1c98b1b424f',
            'card_id' => 'plugin_carbon_report_embodied_adpf_impact',
            'x' => 50,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_adpf_impact_98666dec-a227-4b38-84de-4ddedd755c68',
            'card_id' => 'plugin_carbon_report_usage_adpf_impact',
            'x' => 51,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_adpf_impact_18e3856b-5d09-4aad-8824-c0cce618f409',
            'card_id' => 'plugin_carbon_all_scopes_adpf_impact',
            'x' => 52,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_ap_impact_668208ee-6acf-443c-9423-3a21da2eef4a',
            'card_id' => 'plugin_carbon_report_embodied_ap_impact',
            'x' => 53,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_ap_impact_3af4c34f-1432-4da8-88f6-f1a03ad81e34',
            'card_id' => 'plugin_carbon_report_usage_ap_impact',
            'x' => 54,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_ap_impact_55d25111-d4c5-4705-84b5-3010ca8b5621',
            'card_id' => 'plugin_carbon_all_scopes_ap_impact',
            'x' => 55,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_ctue_impact_5dbf0b37-7dfd-4030-8af1-3affd23febcc',
            'card_id' => 'plugin_carbon_report_embodied_ctue_impact',
            'x' => 56,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_ctue_impact_ff05934f-010f-4d10-a245-cdd8392ce981',
            'card_id' => 'plugin_carbon_report_usage_ctue_impact',
            'x' => 57,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_ctue_impact_2418bbff-0d46-4854-b521-8c0118c6495f',
            'card_id' => 'plugin_carbon_all_scopes_ctue_impact',
            'x' => 58,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_epf_impact_368c947d-8459-4137-8a85-033231e8c66b',
            'card_id' => 'plugin_carbon_report_embodied_epf_impact',
            'x' => 59,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_epf_impact_a035349d-3790-4827-b8ca-8b649d1cb2c4',
            'card_id' => 'plugin_carbon_report_usage_epf_impact',
            'x' => 60,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_epf_impact_d3eef84b-939b-454c-b709-7b0350d59789',
            'card_id' => 'plugin_carbon_all_scopes_epf_impact',
            'x' => 61,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_epm_impact_36db5850-8080-46ac-ba91-e523a9aa980e',
            'card_id' => 'plugin_carbon_report_embodied_epm_impact',
            'x' => 62,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_epm_impact_dbf772ed-7772-4f0b-aa30-a4d3e417f22e',
            'card_id' => 'plugin_carbon_report_usage_epm_impact',
            'x' => 63,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_epm_impact_4c0f6c69-d3c7-4bc2-bb0b-5ae995cf402f',
            'card_id' => 'plugin_carbon_all_scopes_epm_impact',
            'x' => 64,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_embodied_ept_impact_90310b53-dd50-42f9-81bc-d4ac18ffeeac',
            'card_id' => 'plugin_carbon_report_embodied_ept_impact',
            'x' => 65,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_usage_ept_impact_83f60c22-c756-44fb-b2ff-db8e53467db0',
            'card_id' => 'plugin_carbon_report_usage_ept_impact',
            'x' => 66,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_all_scopes_ept_impact_ce68b5ca-3a93-4d03-b14a-27053aa8215a',
            'card_id' => 'plugin_carbon_all_scopes_ept_impact',
            'x' => 67,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_information_video_a9803e78-3f7c-4725-a916-8ae2726b045f',
            'card_id' => 'plugin_carbon_report_information_video',
            'x' => 68,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_report_methodology_information_6b0daec1-b4f4-42a0-b84c-506d47441b9a',
            'card_id' => 'plugin_carbon_report_methodology_information',
            'x' => 69,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_assets_completeness_ratio_7913b7e4-1ce8-4537-8f97-7ff11d382195',
            'card_id' => 'plugin_carbon_assets_completeness_ratio',
            'x' => 70,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_assets_completeness_9cdf67f1-599d-4e94-b61a-97f001d996c4',
            'card_id' => 'plugin_carbon_assets_completeness',
            'x' => 71,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_complete_Ordinateurs_d0ba3f2d-7995-4af0-b09b-f1a0aaed1972',
            'card_id' => 'plugin_carbon_complete_Ordinateurs',
            'x' => 72,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_incomplete_Ordinateurs_6c926f62-5122-4fb3-b897-6b4f4f0dd102',
            'card_id' => 'plugin_carbon_incomplete_Ordinateurs',
            'x' => 73,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_complete_Moniteurs_e9758adb-756a-4ddc-93bd-9ebc6adb7e14',
            'card_id' => 'plugin_carbon_complete_Moniteurs',
            'x' => 74,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_incomplete_Moniteurs_ee1879d9-f17a-4fa2-ac04-6c843f9b5424',
            'card_id' => 'plugin_carbon_incomplete_Moniteurs',
            'x' => 75,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_complete_Matériels réseau_540ff6ec-294f-4bd4-8463-403024d5fd10',
            'card_id' => 'plugin_carbon_complete_Matériels réseau',
            'x' => 76,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_incomplete_Matériels réseau_95a6665a-6a80-40fd-9d7e-3bae1c0f3710',
            'card_id' => 'plugin_carbon_incomplete_Matériels réseau',
            'x' => 77,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_gwp_impact_1a3af7a6-c6b7-482b-b71b-7abebf4e64a1',
            'card_id' => 'plugin_carbon_embodied_gwp_impact',
            'x' => 78,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_adp_impact_c35e9640-38f7-41ea-8073-a43f2e345753',
            'card_id' => 'plugin_carbon_embodied_adp_impact',
            'x' => 79,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_pe_impact_ee341946-4ecb-4d99-af86-b95a9220e5cc',
            'card_id' => 'plugin_carbon_embodied_pe_impact',
            'x' => 80,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_gwppb_impact_81e6989f-e9c4-47a1-985c-8b08242cd1ba',
            'card_id' => 'plugin_carbon_embodied_gwppb_impact',
            'x' => 81,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_gwppf_impact_72944427-8906-4704-bbd1-0b02bc91f630',
            'card_id' => 'plugin_carbon_embodied_gwppf_impact',
            'x' => 82,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_gwpplu_impact_922af44e-ef98-4ae7-bdae-5368c260cb12',
            'card_id' => 'plugin_carbon_embodied_gwpplu_impact',
            'x' => 83,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_ir_impact_e324e274-89fb-404e-af75-a8e8ec102d37',
            'card_id' => 'plugin_carbon_embodied_ir_impact',
            'x' => 84,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_lu_impact_6abd5184-ec17-421a-bc50-ad910bb2318d',
            'card_id' => 'plugin_carbon_embodied_lu_impact',
            'x' => 85,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_odp_impact_bf940855-2d23-4b98-8bde-018e98b1cd7e',
            'card_id' => 'plugin_carbon_embodied_odp_impact',
            'x' => 86,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_pm_impact_c0b42778-4282-4cca-9e30-64b27ae6bdf5',
            'card_id' => 'plugin_carbon_embodied_pm_impact',
            'x' => 87,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_pocp_impact_2121e98f-381b-44ba-acb6-9315ae191678',
            'card_id' => 'plugin_carbon_embodied_pocp_impact',
            'x' => 88,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_wu_impact_b49c53af-098f-4f1b-8187-8497b9dd2fde',
            'card_id' => 'plugin_carbon_embodied_wu_impact',
            'x' => 89,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_mips_impact_9d5e26cd-7691-4fbb-8a98-5f31b77d8eb7',
            'card_id' => 'plugin_carbon_embodied_mips_impact',
            'x' => 90,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_adpe_impact_36e1a977-d7d6-4891-82c7-c004f575302a',
            'card_id' => 'plugin_carbon_embodied_adpe_impact',
            'x' => 91,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_adpf_impact_e28353b4-5ce2-46e8-a4a4-884665cdc5e1',
            'card_id' => 'plugin_carbon_embodied_adpf_impact',
            'x' => 92,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_ap_impact_39e8234d-6a60-48b8-8a12-bffe263279b3',
            'card_id' => 'plugin_carbon_embodied_ap_impact',
            'x' => 93,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_ctue_impact_75782802-763d-4826-bbb2-236a9aa12fc8',
            'card_id' => 'plugin_carbon_embodied_ctue_impact',
            'x' => 94,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_epf_impact_2c36a18f-c326-4a42-b50e-131881989072',
            'card_id' => 'plugin_carbon_embodied_epf_impact',
            'x' => 95,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_epm_impact_8031d7b2-d426-4d93-b223-f96c55436270',
            'card_id' => 'plugin_carbon_embodied_epm_impact',
            'x' => 96,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_embodied_ept_impact_eaea1261-2ba0-41c0-95e2-9004b727b94d',
            'card_id' => 'plugin_carbon_embodied_ept_impact',
            'x' => 97,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_gwp_impact_b28158c7-b1ec-4bb7-9aa7-95b7d789ecb1',
            'card_id' => 'plugin_carbon_usage_gwp_impact',
            'x' => 98,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_adp_impact_ac9bde80-8e66-4651-840c-fbe15eb58f2f',
            'card_id' => 'plugin_carbon_usage_adp_impact',
            'x' => 99,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_pe_impact_187869d0-3d6a-48f9-ba69-4db07d55f07f',
            'card_id' => 'plugin_carbon_usage_pe_impact',
            'x' => 100,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_gwppb_impact_70af0ef7-be82-45e9-98bc-525c801590c8',
            'card_id' => 'plugin_carbon_usage_gwppb_impact',
            'x' => 101,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_gwppf_impact_2c77cbff-240b-464f-b0ad-9154b7b4dced',
            'card_id' => 'plugin_carbon_usage_gwppf_impact',
            'x' => 102,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_gwpplu_impact_6145fcda-b66d-4ea0-9943-5f77202aa8fb',
            'card_id' => 'plugin_carbon_usage_gwpplu_impact',
            'x' => 103,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_ir_impact_ffcff34d-0628-4da1-bf79-f2d9903ca834',
            'card_id' => 'plugin_carbon_usage_ir_impact',
            'x' => 104,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_lu_impact_697e7c31-eedf-4e64-933c-6e34f8d3154a',
            'card_id' => 'plugin_carbon_usage_lu_impact',
            'x' => 105,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_odp_impact_9d5cd526-9c6f-4968-8f84-b1f05694cb50',
            'card_id' => 'plugin_carbon_usage_odp_impact',
            'x' => 106,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_pm_impact_e6f45c08-ffe3-4c29-b209-23f00b07b9e9',
            'card_id' => 'plugin_carbon_usage_pm_impact',
            'x' => 107,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_pocp_impact_bc094f8e-041b-4729-9569-6d97afc5b9ed',
            'card_id' => 'plugin_carbon_usage_pocp_impact',
            'x' => 108,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_wu_impact_682c7ad5-54be-47a8-81fd-61c9c2092cec',
            'card_id' => 'plugin_carbon_usage_wu_impact',
            'x' => 109,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_mips_impact_2caa8f8d-08b3-4ee5-9f52-c5864fd5947f',
            'card_id' => 'plugin_carbon_usage_mips_impact',
            'x' => 110,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_adpe_impact_ca0dd24c-34e4-4bb0-a62c-119ad3aa290f',
            'card_id' => 'plugin_carbon_usage_adpe_impact',
            'x' => 111,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_adpf_impact_36a74bb8-ae5a-4145-bb4e-23eb05d80bbd',
            'card_id' => 'plugin_carbon_usage_adpf_impact',
            'x' => 112,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_ap_impact_d5bc83d8-886a-4660-923d-7c046ea5c322',
            'card_id' => 'plugin_carbon_usage_ap_impact',
            'x' => 113,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_ctue_impact_5a948ced-d142-4779-bbbf-6531e6afbae8',
            'card_id' => 'plugin_carbon_usage_ctue_impact',
            'x' => 114,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_epf_impact_0c7cc032-2cf8-4dc0-a4fa-a32a4fa73b4c',
            'card_id' => 'plugin_carbon_usage_epf_impact',
            'x' => 115,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_epm_impact_dbd5487c-6eee-45e8-afeb-371003d19598',
            'card_id' => 'plugin_carbon_usage_epm_impact',
            'x' => 116,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ], [
            'gridstack_id' => 'plugin_carbon_usage_ept_impact_62e94166-2232-4630-9d20-982fa8c71a49',
            'card_id' => 'plugin_carbon_usage_ept_impact',
            'x' => 117,
            'y' => 1,
            'width' => 1,
            'height' => 1,
        ],
    ];

    private array $expected_migration_result = [
        'plugin_carbon_all_scopes_adp_impact' => 'plugin_carbon_all_scopes_adp_impact',
        'plugin_carbon_all_scopes_adpe_impact' => 'plugin_carbon_all_scopes_adpe_impact',
        'plugin_carbon_all_scopes_adpf_impact' => 'plugin_carbon_all_scopes_adpf_impact',
        'plugin_carbon_all_scopes_ap_impact' => 'plugin_carbon_all_scopes_ap_impact',
        'plugin_carbon_all_scopes_ctue_impact' => 'plugin_carbon_all_scopes_ctue_impact',
        'plugin_carbon_all_scopes_epf_impact' => 'plugin_carbon_all_scopes_epf_impact',
        'plugin_carbon_all_scopes_epm_impact' => 'plugin_carbon_all_scopes_epm_impact',
        'plugin_carbon_all_scopes_ept_impact' => 'plugin_carbon_all_scopes_ept_impact',
        'plugin_carbon_all_scopes_gwp_impact' => 'plugin_carbon_all_scopes_gwp_impact',
        'plugin_carbon_all_scopes_gwppb_impact' => 'plugin_carbon_all_scopes_gwppb_impact',
        'plugin_carbon_all_scopes_gwppf_impact' => 'plugin_carbon_all_scopes_gwppf_impact',
        'plugin_carbon_all_scopes_gwpplu_impact' => 'plugin_carbon_all_scopes_gwpplu_impact',
        'plugin_carbon_all_scopes_ir_impact' => 'plugin_carbon_all_scopes_ir_impact',
        'plugin_carbon_all_scopes_lu_impact' => 'plugin_carbon_all_scopes_lu_impact',
        'plugin_carbon_all_scopes_mips_impact' => 'plugin_carbon_all_scopes_mips_impact',
        'plugin_carbon_all_scopes_odp_impact' => 'plugin_carbon_all_scopes_odp_impact',
        'plugin_carbon_all_scopes_pe_impact' => 'plugin_carbon_all_scopes_pe_impact',
        'plugin_carbon_all_scopes_pm_impact' => 'plugin_carbon_all_scopes_pm_impact',
        'plugin_carbon_all_scopes_pocp_impact' => 'plugin_carbon_all_scopes_pocp_impact',
        'plugin_carbon_all_scopes_wu_impact' => 'plugin_carbon_all_scopes_wu_impact',
        'plugin_carbon_assets_completeness' => 'plugin_carbon_assets_completeness',
        'plugin_carbon_assets_completeness_ratio' => 'plugin_carbon_assets_completeness_ratio',
        'plugin_carbon_complete_Matériels réseau' => 'plugin_carbon_complete_networkequipment',
        'plugin_carbon_complete_Moniteurs' => 'plugin_carbon_complete_monitor',
        'plugin_carbon_complete_Ordinateurs' => 'plugin_carbon_complete_computer',
        'plugin_carbon_embodied_adp_impact' => 'plugin_carbon_embodied_adp_impact',
        'plugin_carbon_embodied_adpe_impact' => 'plugin_carbon_embodied_adpe_impact',
        'plugin_carbon_embodied_adpf_impact' => 'plugin_carbon_embodied_adpf_impact',
        'plugin_carbon_embodied_ap_impact' => 'plugin_carbon_embodied_ap_impact',
        'plugin_carbon_embodied_ctue_impact' => 'plugin_carbon_embodied_ctue_impact',
        'plugin_carbon_embodied_epf_impact' => 'plugin_carbon_embodied_epf_impact',
        'plugin_carbon_embodied_epm_impact' => 'plugin_carbon_embodied_epm_impact',
        'plugin_carbon_embodied_ept_impact' => 'plugin_carbon_embodied_ept_impact',
        'plugin_carbon_embodied_gwp_impact' => 'plugin_carbon_embodied_gwp_impact',
        'plugin_carbon_embodied_gwppb_impact' => 'plugin_carbon_embodied_gwppb_impact',
        'plugin_carbon_embodied_gwppf_impact' => 'plugin_carbon_embodied_gwppf_impact',
        'plugin_carbon_embodied_gwpplu_impact' => 'plugin_carbon_embodied_gwpplu_impact',
        'plugin_carbon_embodied_ir_impact' => 'plugin_carbon_embodied_ir_impact',
        'plugin_carbon_embodied_lu_impact' => 'plugin_carbon_embodied_lu_impact',
        'plugin_carbon_embodied_mips_impact' => 'plugin_carbon_embodied_mips_impact',
        'plugin_carbon_embodied_odp_impact' => 'plugin_carbon_embodied_odp_impact',
        'plugin_carbon_embodied_pe_impact' => 'plugin_carbon_embodied_pe_impact',
        'plugin_carbon_embodied_pm_impact' => 'plugin_carbon_embodied_pm_impact',
        'plugin_carbon_embodied_pocp_impact' => 'plugin_carbon_embodied_pocp_impact',
        'plugin_carbon_embodied_wu_impact' => 'plugin_carbon_embodied_wu_impact',
        'plugin_carbon_incomplete_Matériels réseau' => 'plugin_carbon_incomplete_networkequipment',
        'plugin_carbon_incomplete_Moniteurs' => 'plugin_carbon_incomplete_monitor',
        'plugin_carbon_incomplete_Ordinateurs' => 'plugin_carbon_incomplete_computer',
        'plugin_carbon_incomplete_matériels réseau_ratio' => 'plugin_carbon_incomplete_networkequipment_ratio',
        'plugin_carbon_incomplete_moniteurs_ratio' => 'plugin_carbon_incomplete_monitor_ratio',
        'plugin_carbon_incomplete_ordinateurs_ratio' => 'plugin_carbon_incomplete_computer_ratio',
        'plugin_carbon_report_biggest_gwp_per_model' => 'plugin_carbon_biggest_gwp_per_model',
        'plugin_carbon_report_embodied_adp_impact' => 'plugin_carbon_embodied_adp_impact',
        'plugin_carbon_report_embodied_adpe_impact' => 'plugin_carbon_embodied_adpe_impact',
        'plugin_carbon_report_embodied_adpf_impact' => 'plugin_carbon_embodied_adpf_impact',
        'plugin_carbon_report_embodied_ap_impact' => 'plugin_carbon_embodied_ap_impact',
        'plugin_carbon_report_embodied_ctue_impact' => 'plugin_carbon_embodied_ctue_impact',
        'plugin_carbon_report_embodied_epf_impact' => 'plugin_carbon_embodied_epf_impact',
        'plugin_carbon_report_embodied_epm_impact' => 'plugin_carbon_embodied_epm_impact',
        'plugin_carbon_report_embodied_ept_impact' => 'plugin_carbon_embodied_ept_impact',
        'plugin_carbon_report_embodied_gwp_impact' => 'plugin_carbon_embodied_gwp_impact',
        'plugin_carbon_report_embodied_gwppb_impact' => 'plugin_carbon_embodied_gwppb_impact',
        'plugin_carbon_report_embodied_gwppf_impact' => 'plugin_carbon_embodied_gwppf_impact',
        'plugin_carbon_report_embodied_gwpplu_impact' => 'plugin_carbon_embodied_gwpplu_impact',
        'plugin_carbon_report_embodied_ir_impact' => 'plugin_carbon_embodied_ir_impact',
        'plugin_carbon_report_embodied_lu_impact' => 'plugin_carbon_embodied_lu_impact',
        'plugin_carbon_report_embodied_mips_impact' => 'plugin_carbon_embodied_mips_impact',
        'plugin_carbon_report_embodied_odp_impact' => 'plugin_carbon_embodied_odp_impact',
        'plugin_carbon_report_embodied_pe_impact' => 'plugin_carbon_embodied_pe_impact',
        'plugin_carbon_report_embodied_pm_impact' => 'plugin_carbon_embodied_pm_impact',
        'plugin_carbon_report_embodied_pocp_impact' => 'plugin_carbon_embodied_pocp_impact',
        'plugin_carbon_report_embodied_wu_impact' => 'plugin_carbon_embodied_wu_impact',
        'plugin_carbon_report_information_video' => 'plugin_carbon_information_video',
        'plugin_carbon_report_methodology_information' => 'plugin_carbon_methodology_information',
        'plugin_carbon_report_usage_adp_impact' => 'plugin_carbon_usage_adp_impact',
        'plugin_carbon_report_usage_adpe_impact' => 'plugin_carbon_usage_adpe_impact',
        'plugin_carbon_report_usage_adpf_impact' => 'plugin_carbon_usage_adpf_impact',
        'plugin_carbon_report_usage_ap_impact' => 'plugin_carbon_usage_ap_impact',
        'plugin_carbon_report_usage_carbon_emission_two_last_months' => 'plugin_carbon_usage_carbon_emission_two_last_months',
        'plugin_carbon_report_usage_carbon_emission_ytd' => 'plugin_carbon_usage_carbon_emission_ytd',
        'plugin_carbon_report_usage_carbon_emissions_graph' => 'plugin_carbon_usage_carbon_emissions_graph',
        'plugin_carbon_report_usage_ctue_impact' => 'plugin_carbon_usage_ctue_impact',
        'plugin_carbon_report_usage_epf_impact' => 'plugin_carbon_usage_epf_impact',
        'plugin_carbon_report_usage_epm_impact' => 'plugin_carbon_usage_epm_impact',
        'plugin_carbon_report_usage_ept_impact' => 'plugin_carbon_usage_ept_impact',
        'plugin_carbon_report_usage_gwp_impact' => 'plugin_carbon_usage_gwp_impact',
        'plugin_carbon_report_usage_gwppb_impact' => 'plugin_carbon_usage_gwppb_impact',
        'plugin_carbon_report_usage_gwppf_impact' => 'plugin_carbon_usage_gwppf_impact',
        'plugin_carbon_report_usage_gwpplu_impact' => 'plugin_carbon_usage_gwpplu_impact',
        'plugin_carbon_report_usage_ir_impact' => 'plugin_carbon_usage_ir_impact',
        'plugin_carbon_report_usage_lu_impact' => 'plugin_carbon_usage_lu_impact',
        'plugin_carbon_report_usage_mips_impact' => 'plugin_carbon_usage_mips_impact',
        'plugin_carbon_report_usage_odp_impact' => 'plugin_carbon_usage_odp_impact',
        'plugin_carbon_report_usage_pe_impact' => 'plugin_carbon_usage_pe_impact',
        'plugin_carbon_report_usage_pm_impact' => 'plugin_carbon_usage_pm_impact',
        'plugin_carbon_report_usage_pocp_impact' => 'plugin_carbon_usage_pocp_impact',
        'plugin_carbon_report_usage_wu_impact' => 'plugin_carbon_usage_wu_impact',
        'plugin_carbon_usage_adp_impact' => 'plugin_carbon_usage_adp_impact',
        'plugin_carbon_usage_adpe_impact' => 'plugin_carbon_usage_adpe_impact',
        'plugin_carbon_usage_adpf_impact' => 'plugin_carbon_usage_adpf_impact',
        'plugin_carbon_usage_ap_impact' => 'plugin_carbon_usage_ap_impact',
        'plugin_carbon_usage_ctue_impact' => 'plugin_carbon_usage_ctue_impact',
        'plugin_carbon_usage_epf_impact' => 'plugin_carbon_usage_epf_impact',
        'plugin_carbon_usage_epm_impact' => 'plugin_carbon_usage_epm_impact',
        'plugin_carbon_usage_ept_impact' => 'plugin_carbon_usage_ept_impact',
        'plugin_carbon_usage_gwp_impact' => 'plugin_carbon_usage_gwp_impact',
        'plugin_carbon_usage_gwppb_impact' => 'plugin_carbon_usage_gwppb_impact',
        'plugin_carbon_usage_gwppf_impact' => 'plugin_carbon_usage_gwppf_impact',
        'plugin_carbon_usage_gwpplu_impact' => 'plugin_carbon_usage_gwpplu_impact',
        'plugin_carbon_usage_ir_impact' => 'plugin_carbon_usage_ir_impact',
        'plugin_carbon_usage_lu_impact' => 'plugin_carbon_usage_lu_impact',
        'plugin_carbon_usage_mips_impact' => 'plugin_carbon_usage_mips_impact',
        'plugin_carbon_usage_odp_impact' => 'plugin_carbon_usage_odp_impact',
        'plugin_carbon_usage_pe_impact' => 'plugin_carbon_usage_pe_impact',
        'plugin_carbon_usage_pm_impact' => 'plugin_carbon_usage_pm_impact',
        'plugin_carbon_usage_pocp_impact' => 'plugin_carbon_usage_pocp_impact',
        'plugin_carbon_usage_wu_impact' => 'plugin_carbon_usage_wu_impact',
    ];
}
