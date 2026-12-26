<?php

/**
 * Marker interface for database entity models.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2025.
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
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace GeebyDeeby\Db\Entity;

/**
 * Marker interface for database entity models.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface EntityInterface
{
    /**
     * Return an array representation of the entity.
     *
     * @return array
     */
    public function toArray();

    /**
     * Given an array of database field name => value, populate the entity.
     *
     * @param array $values Values to populate.
     *
     * @return static
     */
    public function populateFromArray(array $values): static;

    /**
     * Get an array of primary key fields for the entity.
     *
     * @return array
     */
    public function getPrimaryKeyColumn();

    /**
     * Get primary key value for the table.
     *
     * @return int
     */
    public function getPrimaryKeyValue();
}
