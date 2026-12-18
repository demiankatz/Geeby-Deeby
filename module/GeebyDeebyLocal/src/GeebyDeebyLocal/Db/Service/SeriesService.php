<?php

/**
 * Local extensions to database service for the Series table.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2026.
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
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeebyLocal\Db\Service;

use GeebyDeeby\Db\Entity\Edition;
use GeebyDeeby\Db\Entity\Series;
use GeebyDeeby\Db\Entity\SeriesAttributesValue;

/**
 * Local extensions to database service for the Series table.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class SeriesService extends \GeebyDeeby\Db\Service\SeriesService
{
    /**
     * Retrieve progress statistics.
     *
     * @return array
     */
    public function getProgressStatistics(): array
    {
        $dql = 'SELECT s.id AS Series_ID, s.seriesName AS Series_Name, COUNT(DISTINCT e.item) AS Item_Count, '
            . 'sourceT.value AS source, statusT.value AS status'
            . ' FROM ' . Series::class . ' s'
            . ' LEFT JOIN ' . Edition::class . ' e ON s.id=e.series'
            . ' LEFT JOIN ' . SeriesAttributesValue::class . ' sourceT ON s.id=sourceT.series AND sourceT.attribute=16'
            . ' LEFT JOIN ' . SeriesAttributesValue::class . ' statusT ON s.id=statusT.series AND statusT.attribute=17'
            . ' WHERE e.parentEdition IS NULL'
            . ' GROUP BY s.id'
            . ' ORDER BY s.seriesName';
        $query = $this->entityManager->createQuery($dql);
        return $query->getResult();
    }
}
