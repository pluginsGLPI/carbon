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

namespace GlpiPlugin\Carbon\Dashboard\Tests;

use GlpiPlugin\Carbon\Dashboard\Grid;
use GlpiPlugin\Carbon\Dashboard\Widget;
use GlpiPlugin\Carbon\Tests\DbTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Grid::class)]
class GridTest extends DbTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->login('glpi', 'glpi');
    }

    public function testDashboardCardsHaveLabels(): void
    {
        $cards = Grid::getDashboardCards();
        $widgets = Widget::WidgetTypes();

        $this->assertNotEmpty($cards);
        foreach ($cards as $card_id => $card) {
            // Check that card have a label and that the label is a string
            $this->assertArrayHasKey('label', $card, "Dashboard card '$card_id' has no label");
            $this->assertIsString($card['label'], "Dashboard card '$card_id' label is not a string");
            // Check unregistered widget types
            $options = json_decode($card['card_options'] ?? '{}', true);
            if (isset($options['widgettype']) && !isset($widgets[$options['widgettype']])) {
                $this->fail("Dashboard card '$card_id' has an unregistered widget type '{$options['widgettype']}'");
            }
        }
    }
}
