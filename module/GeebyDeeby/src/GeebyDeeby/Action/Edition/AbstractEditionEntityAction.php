<?php

/**
 * Abstract edition entity action.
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
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Action\Edition;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\EditionsAttributesValueService;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\EditionsFullTextAttributesValueService;
use GeebyDeeby\Db\Service\EditionsFullTextService;
use GeebyDeeby\Db\Service\EditionsImageService;
use GeebyDeeby\Db\Service\EditionsIsbnService;
use GeebyDeeby\Db\Service\EditionsOclcNumberService;
use GeebyDeeby\Db\Service\EditionsPlatformService;
use GeebyDeeby\Db\Service\EditionsProductCodeService;
use GeebyDeeby\Db\Service\EditionsReleaseDateService;
use GeebyDeeby\Db\Service\ItemsCreatorService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;

use function is_object;

/**
 * Abstract edition entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractEditionEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager $dbServiceManager Database service manager
     */
    #[Autowire]
    public function __construct(
        protected PluginManager $dbServiceManager
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a edition (or return null if not found).
     *
     * @param array $extras     Extra parameters to send to view
     * @param ?int  $overrideId ID to use instead of the route match (optional)
     */
    protected function getEditionTemplateParams(array $extras = [], ?int $overrideId = null): ?array
    {
        $id = $overrideId ?? $this->getRouteParam('id');
        $entity = (null === $id)
            ? null : $this->dbServiceManager->get(EditionService::class)->getByPrimaryKey((int)$id);
        if (!is_object($entity)) {
            return null;
        }
        $itemEntity = $entity->getItem();
        $item = $itemEntity->toArray();
        if ($ian = $entity->getPreferredItemAlternateTitle()) {
            $item['Item_AltName'] = $ian->getAltName();
        }
        if ($seriesEntity = $entity->getSeries()) {
            $series = $seriesEntity->toArray();
            if ($san = $entity->getPreferredSeriesAlternateTitle()) {
                $series['Series_AltName'] = $san->getAltName();
            }
        } else {
            $series = [];
        }
        $extras['editionAttributes'] = $this->dbServiceManager->get(EditionsAttributesValueService::class)
            ->getAttributesForEdition($id);
        return ['edition' => $entity->toArray(), 'item' => $item, 'series' => $series] + $extras;
    }

    /**
     * Get full text attribute value data.
     *
     * @param array $fullText Data from the EditionsFullTextService
     */
    protected function getFullTextAttributes(array $fullText): array
    {
        $fullTextAttributes = [];
        if ($fullText) {
            $service = $this->dbServiceManager->get(EditionsFullTextAttributesValueService::class);
            $ids = array_map(fn ($current) => $current->getId(), $fullText);
            foreach ($service->getAttributesForFullTextIDs($ids) as $attr) {
                $fullTextAttributes[$attr['Editions_Full_Text_ID']][] = $attr;
            }
        }
        return $fullTextAttributes;
    }

    /**
     * Get view parameters populated with edition-specific details (or return null if the edition is not found).
     *
     * @param ?int $overrideId ID to use instead of the route match (optional)
     */
    public function getEditionTemplateParamsWithExtraDetails(?int $overrideId = null): ?array
    {
        $params = $this->getEditionTemplateParams([], $overrideId);
        if ($params === null) {
            return null;
        }
        $id = $params['edition']['Edition_ID'];
        $params['creators'] = $this->dbServiceManager->get(ItemsCreatorService::class)
            ->getCreatorsForItem($params['edition']['Item_ID']);
        $params['credits'] = $this->dbServiceManager->get(EditionsCreditService::class)
            ->getCreditsForEdition($id);
        $params['images'] = $this->dbServiceManager->get(EditionsImageService::class)
            ->getImagesForEditionOrParentEdition($id);
        $params['platforms'] = $this->dbServiceManager->get(EditionsPlatformService::class)
            ->getPlatformsForEdition($id);
        $params['dates'] = $this->dbServiceManager->get(EditionsReleaseDateService::class)
            ->getDatesForEditionOrParentEdition($id);
        $params['isbns'] = $this->dbServiceManager->get(EditionsIsbnService::class)->getISBNsForEdition($id);
        $params['codes'] = $this->dbServiceManager->get(EditionsProductCodeService::class)
            ->getProductCodesForEdition($id);
        $params['oclcNumbers'] = $this->dbServiceManager->get(EditionsOclcNumberService::class)
            ->getOCLCNumbersForEdition($id);

        // Process full text:
        $params['fullText'] = $this->dbServiceManager->get(EditionsFullTextService::class)
            ->getFullTextForEditionOrParentEdition($id);
        $params['fullTextAttributes'] = $this->getFullTextAttributes($params['fullText']);

        // Process edition-specific data:
        $editionService = $this->dbServiceManager->get(EditionService::class);
        $params['publishers'] = $editionService->getPublishersForEdition($id);
        $params['parent'] = $editionService->getParentItemForEdition($id);
        $params['children'] = $editionService->getItemsForEdition($id);

        return $params;
    }
}
