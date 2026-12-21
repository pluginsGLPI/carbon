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
use Glpi\Application\Environment;
use InvalidArgumentException;
use RuntimeException;

/**
 * Resolve a class name to an instance of that class.
 *
 * Permits to inject specific instances for testing purposes, while ensuring that only allowed classes can be resolved.
 */
class Resolver
{
    private static array $instances = [];

    /**
     * Configure the resolver to return a specific instance for a given class name.
     * Useful for testing purposes to inject mock objects.
     *
     * @param string $className The class name for which to set the instance
     * @param object $instance  The instance to return when resolving the class name
     * @throws RuntimeException if trying to set an instance in a production environment
     * @return void
     */
    public static function set(
        string $className,
        object $instance
    ): void {
        if (!Environment::get()->shouldEnableTestResources()) {
            throw new RuntimeException("Cannot set instance for $className in production environment");
        }
        self::$instances[$className] = $instance;
    }

    /**
     * Get an instance of the specified class
     *
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    public static function get(string $className): object
    {
        if (!self::isAllowedClass($className)) {
            throw new InvalidArgumentException("Class $className is not aallowed to be resolved by Resolver");
        }

        if (isset(self::$instances[$className])) {
            return self::$instances[$className];
        }

        // @phpstan-ignore glpi.forbidDynamicInstantiation (the class has been checked to be allowed)
        return new $className();
    }

    /**
     * Verifies if a class is allowed to be resolved by the Resolver.
     *
     * @param class-string $className the class name to verify
     * @return bool true if the classname is whitelisted
     */
    private static function isAllowedClass(string $className): bool
    {
        if (is_subclass_of($className, CommonGLPI::class)) {
            return true;
        }

        if (str_starts_with($className, 'GlpiPlugin\\Carbon\\')) {
            return true;
        }

        return false;
    }

    /**
     * Reset the forced instances.
     * This is useful for testing purposes to ensure a clean state between tests.
     * @return void
     */
    public static function reset(): void
    {
        self::$instances = [];
    }
}
