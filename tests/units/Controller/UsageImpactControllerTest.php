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

namespace GlpiPlugin\Carbon\Tests\Controller;

use Computer as GlpiComputer;
use Glpi\Exception\Http\AccessDeniedHttpException;
use Glpi\Exception\Http\BadRequestHttpException;
use Glpi\Http\RedirectResponse;
use GlpiPlugin\Carbon\Controller\UsageImpactController;
use GlpiPlugin\Carbon\Dependency\Resolver;
use GlpiPlugin\Carbon\Impact\History\Computer as ComputerHistory;
use GlpiPlugin\Carbon\Tests\DbTestCase;
use GlpiPlugin\Carbon\UsageImpact;
use GlpiPlugin\Carbon\UsageInfo;
use Html;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(UsageImpactController::class)]
final class UsageImpactControllerTest extends DbTestCase
{
    public function test_handle_dispatches_reset_all_action(): void
    {
        $this->login('glpi', 'glpi');

        $response = (new UsageImpactController())->handle(
            Request::create('/', 'POST', ['reset_all' => '1'])
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(Html::getBackUrl(), $response->getTargetUrl());
        $this->assertSame(
            [__('All usage impact data has been reset.', 'carbon')],
            $_SESSION['MESSAGE_AFTER_REDIRECT'][INFO]
        );
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_handle_rejects_unknown_action(): void
    {
        $this->login('glpi', 'glpi');

        $this->expectException(BadRequestHttpException::class);

        (new UsageImpactController())->handle(Request::create('/', 'POST'));
    }

    public static function protectedActionsProvider(): iterable
    {
        yield 'update' => [['update' => '1']];
        yield 'reset all' => [['reset_all' => '1']];
        yield 'reset' => [['reset' => '1']];
        yield 'calculate' => [['calculate' => '1']];
        yield 'no action' => [[]];
    }

    #[DataProvider('protectedActionsProvider')]
    public function test_handle_denies_users_without_report_read_right(array $parameters): void
    {
        $this->login('glpi', 'glpi');
        $_SESSION['glpiactiveprofile'][UsageInfo::$rightname] = 0;

        $this->expectException(AccessDeniedHttpException::class);

        (new UsageImpactController())->handle(Request::create('/', 'POST', $parameters));
    }

    public function test_reset_all_denies_users_without_purge_right(): void
    {
        $this->login('glpi', 'glpi');
        $_SESSION['glpiactiveprofile'][UsageInfo::$rightname] = READ;

        $glpi_computer = $this->createItem(GlpiComputer::class);

        $response = (new UsageImpactController())->handle(
            Request::create('/', 'POST', ['reset_all' => $glpi_computer->getID()])
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(1, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR]);
        $this->assertEquals('Reset denied.', $this->getSessionMessage());
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_reset_returns_redirect_when_arguments_are_missing(): void
    {
        $this->login('glpi', 'glpi');

        $response = $this->callPrivateMethod(
            new UsageImpactController(),
            'reset',
            Request::create('/', 'POST')
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(1, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR]);
        $this->assertEquals('Missing arguments in the request.', $this->getSessionMessage());
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_reset_denies_users_without_purge_right(): void
    {
        $this->login('glpi', 'glpi');
        $_SESSION['glpiactiveprofile'][UsageInfo::$rightname] = READ;

        $glpi_computer = $this->createItem(GlpiComputer::class);

        $request = Request::create('/', 'POST', [
            'itemtype' => GlpiComputer::class,
            'items_id' => $glpi_computer->getID(),
        ]);

        $response = $this->callPrivateMethod(new UsageImpactController(), 'reset', $request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(1, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR]);
        $this->assertEquals('Reset denied.', $this->getSessionMessage());
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_calculate_returns_redirect_when_arguments_are_missing(): void
    {
        $this->login('glpi', 'glpi');

        $response = $this->callPrivateMethod(
            new UsageImpactController(),
            'calculate',
            Request::create('/', 'POST')
        );

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(1, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR]);
        $this->assertEquals('Missing arguments in request.', $this->getSessionMessage());
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_reset_rejects_invalid_asset_type(): void
    {
        $this->login('glpi', 'glpi');

        $request = Request::create('/', 'POST', [
            'itemtype' => 'UnknownAsset',
            'items_id' => '42',
        ]);

        $response = $this->callPrivateMethod(new UsageImpactController(), 'reset', $request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(1, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR]);
        $this->assertEquals('Bad arguments.', $this->getSessionMessage());
        $_SESSION['MESSAGE_AFTER_REDIRECT'] = [];
    }

    public function test_reset_succeeds(): void
    {
        /**
         * Prepare the test environment
         */
        $this->login('glpi', 'glpi');

        $computer = $this->createItem(GlpiComputer::class);
        $usage_impact = $this->createItem(UsageImpact::class, [
            'itemtype' => GlpiComputer::class,
            'items_id' => $computer->getID(),
        ]);

        $request = Request::create('/', 'POST', [
            'itemtype' => GlpiComputer::class,
            'items_id' => $computer->getID(),
        ]);

        Resolver::set(
            GlpiComputer::class,
            $asset_mock = $this->createMock(GlpiComputer::class)
        );
        $asset_mock->expects($this->once())
            ->method('check')->with($computer->getID(), UPDATE);

        Resolver::set(
            UsageImpact::class,
            $usage_impact_mock = $this->createMock(UsageImpact::class)
        );
        $usage_impact_mock->method('getID')->willReturn($usage_impact->getID());
        $usage_impact_mock->expects($this->once())
            ->method('getFromDBByCrit')
            ->with([
                'itemtype' => GlpiComputer::class,
                'items_id' => $computer->getID(),
            ])
            ->willReturn(true);
        $usage_impact_mock->method('isNewItem')->willReturn(false);
        $usage_impact_mock->expects($this->once())
            ->method('check')->with($usage_impact->getID(), PURGE);

        Resolver::set(
            ComputerHistory::class,
            $gwp_impact_mock = $this->createMock(ComputerHistory::class)
        );
        $gwp_impact_mock->expects($this->once())
            ->method('getItemtype')->willReturn(GlpiComputer::class);

        $gwp_impact_mock->expects($this->once())
            ->method('resetForItem')
            ->with($computer->getID())
            ->willReturn(true);
        $usage_impact_mock->expects($this->once())
            ->method('deleteByCriteria')
            ->with([
                'itemtype' => GlpiComputer::class,
                'items_id' => $computer->getID(),
            ])
            ->willReturn(true);

        /**
         * Do the test
         */
        $response = $this->callPrivateMethod(new UsageImpactController(), 'reset', $request);

        /**
         * Assert the results
         */
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertCount(0, $_SESSION['MESSAGE_AFTER_REDIRECT'][ERROR] ?? []);
        $this->assertCount(0, $_SESSION['MESSAGE_AFTER_REDIRECT'][INFO] ?? []);
    }
}
