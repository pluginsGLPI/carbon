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

use Glpi\Dashboard\Item as DashboardItem;

/** @var DBmysql $DB */
/** @var Migration $migration */

// find the dashboard items that have been removed in 1.4.1 and migrate them to the new ones
// - plugin_carbon_report_embodied_*_impact --> plugin_carbon_embodied_*_impact

$result = $DB->request([
    'FROM' => getTableForItemType(DashboardItem::class),
    'WHERE' => [
        'card_id' => ['LIKE', 'plugin_carbon_report_%'],
    ],
]);

// Drop 'report_' prefix from the card_id and gridstack_id
$dashboard_item = new DashboardItem();
foreach ($result as $row) {
    $new_card_id = str_replace('report_', '', $row['card_id']);
    $new_gridstack_id = str_replace('report_', '', $row['gridstack_id']);
    $dashboard_item->update([
        'id' => $row['id'],
        'card_id' => $new_card_id,
        'gridstack_id' => $new_gridstack_id,
    ]);
}

// -------------------------------------------------
// De-localize type names in card__d and gridstack_id
// Only related to completeness statistics
// -------------------------------------------------
$result = $DB->request([
    'FROM' => getTableForItemType(DashboardItem::class),
    'WHERE' => [
        'OR' => [
            ['card_id' => ['LIKE', 'plugin_carbon_complete_%']],
            ['card_id' => ['LIKE', 'plugin_carbon_incomplete_%']],
        ],
    ],
]);

// prepare strings to replace
$languages = Dropdown::getLanguages();
$search_computer = [];
$search_monitor = [];
$search_network_equipment = [];
$initial_language = Session::getLanguage();
foreach ($languages as $language_code => $language_name) {
    Session::loadLanguage($language_code);
    $search_computer[] = Computer::getTypeName(Session::getPluralNumber());
    $search_monitor[] = Monitor::getTypeName(Session::getPluralNumber());
    $search_network_equipment[] = NetworkEquipment::getTypeName(Session::getPluralNumber());
}
Session::loadLanguage($initial_language);
$search_computer = array_unique($search_computer);
$search_monitor = array_unique($search_monitor);
$search_network_equipment = array_unique($search_network_equipment);

// Computers
$replace = strtolower(Computer::class);
foreach ($result as $row) {
    $new_card_id = str_ireplace($search_computer, $replace, $row['card_id']);
    $new_gridstack_id = str_ireplace($search_computer, $replace, $row['gridstack_id']);
    if ($new_card_id !== $row['card_id'] || $new_gridstack_id !== $row['gridstack_id']) {
        $dashboard_item->update([
            'id' => $row['id'],
            'card_id' => $new_card_id,
            'gridstack_id' => $new_gridstack_id,
        ]);
    }
}

// Monitors
$replace = strtolower(Monitor::class);
foreach ($result as $row) {
    $new_card_id = str_ireplace($search_monitor, $replace, $row['card_id']);
    $new_gridstack_id = str_ireplace($search_monitor, $replace, $row['gridstack_id']);
    if ($new_card_id !== $row['card_id'] || $new_gridstack_id !== $row['gridstack_id']) {
        $dashboard_item->update([
            'id' => $row['id'],
            'card_id' => $new_card_id,
            'gridstack_id' => $new_gridstack_id,
        ]);
    }
}

// NetworkEquipment
$replace = strtolower(NetworkEquipment::class);
foreach ($result as $row) {
    $new_card_id = str_ireplace($search_network_equipment, $replace, $row['card_id']);
    $new_gridstack_id = str_ireplace($search_network_equipment, $replace, $row['gridstack_id']);
    if ($new_card_id !== $row['card_id'] || $new_gridstack_id !== $row['gridstack_id']) {
        $dashboard_item->update([
            'id' => $row['id'],
            'card_id' => $new_card_id,
            'gridstack_id' => $new_gridstack_id,
        ]);
    }
}
