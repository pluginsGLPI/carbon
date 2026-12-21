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

namespace GlpiPlugin\Carbon\Dependency;

use CommonGLPI;
use InvalidArgumentException;

class Resolver
{
    private static array $instances = [];

    public static function set(
        string $className,
        object $instance
    ): void {
        self::$instances[$className] = $instance;
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    public static function get(string $className): object
    {
        if (isset(self::$instances[$className])) {
            return self::$instances[$className];
        }

        $is_valid = false;
        if (is_subclass_of($className, CommonGLPI::class)) {
            $is_valid = true;
        }

        if (!$is_valid) {
            throw new InvalidArgumentException("Class $className is not a subclass of CommonGLPI");
        }

        return new $className();
    }

    public static function reset(): void
    {
        self::$instances = [];
    }
}
