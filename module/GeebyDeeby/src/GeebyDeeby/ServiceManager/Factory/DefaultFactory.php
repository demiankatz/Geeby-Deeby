<?php

/**
 * GeebyDeeby Default Factory Attribute.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2026.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see
 * <https://www.gnu.org/licenses/>.
 *
 * @category GeebyDeeby
 * @package  ServiceManager
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\ServiceManager\Factory;

use Attribute;

/**
 * GeebyDeeby Default Factory Attribute.
 *
 * @category GeebyDeeby
 * @package  ServiceManager
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
#[Attribute]
class DefaultFactory
{
    /**
     * Constructor.
     *
     * @param ?string $name       Class name of factory to use by default, null if undetermined
     * @param bool    $autodetect Should we autodetect a factory if $name is unspecified?
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly bool $autodetect = true
    ) {
    }
}
