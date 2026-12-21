<?php

/**
 * Local extensions to database service for the Editions table.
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
use GeebyDeeby\Db\Entity\EditionEntityInterface;
use GeebyDeeby\Db\Entity\Item;
use GeebyDeeby\Db\Entity\SeriesEntityInterface;

/**
 * Local extensions to database service for the Editions table.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditionService extends \GeebyDeeby\Db\Service\EditionService
{
    /**
     * Get editions of the specified type from the specified series that have a position > 0.
     *
     * @param int                   $typeId Material type ID
     * @param SeriesEntityInterface $series Series entity
     *
     * @return EditionEntityInterface[]
     */
    public function getNumberedEditionsOfTypeFromSeries(int $typeId, SeriesEntityInterface $series): array
    {
        $dql = 'SELECT e FROM ' . Edition::class . ' e INNER JOIN ' . Item::class . ' i ON i.id=e.item '
            . 'WHERE e.series=:series AND i.materialType=:type AND e.position>0 ORDER BY e.position';

        $query = $this->entityManager->createQuery($dql);
        $query->setParameters(['series' => $series, 'type' => $typeId]);
        return $query->getResult();
    }

    /**
     * Check if an edition matching the position of the provided edition and the provided material type exists.
     *
     * @param EditionEntityInterface $edition        Edition entity
     * @param int                    $materialTypeId Material type ID
     *
     * @return bool
     */
    public function hasEditionMatchingPositionAndType(EditionEntityInterface $edition, int $materialTypeId): bool
    {
        $dql = 'SELECT e FROM ' . Edition::class . ' e INNER JOIN ' . Item::class . ' i ON i.id=e.item '
            . 'WHERE e.series=:series AND i.materialType=:type AND e.position=:position AND e.volume=:volume '
            . 'AND e.replacementNumber=:replacementNumber';
        $query = $this->entityManager->createQuery($dql);
        $query->setParameters(
            [
                'series' => $edition->getSeries(),
                'type' => $materialTypeId,
                'position' => $edition->getPosition(),
                'volume' => $edition->getVolume(),
                'replacementNumber' => $edition->getReplacementNumber(),
            ]
        );
        return null !== $query->getOneOrNullResult();
    }
}
