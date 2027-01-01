<?php

/**
 * Abstract item entity action.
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

namespace GeebyDeeby\Action\Item;

use GeebyDeeby\Action\Edition\AbstractEditionEntityAction;
use GeebyDeeby\Action\PermissionCheckingInterface;
use GeebyDeeby\Action\PermissionCheckingTrait;
use GeebyDeeby\Db\Service\CollectionService;
use GeebyDeeby\Db\Service\EditionsAttributesValueService;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\EditionsFullTextService;
use GeebyDeeby\Db\Service\EditionsImageService;
use GeebyDeeby\Db\Service\EditionsIsbnService;
use GeebyDeeby\Db\Service\EditionsOclcNumberService;
use GeebyDeeby\Db\Service\EditionsPlatformService;
use GeebyDeeby\Db\Service\EditionsProductCodeService;
use GeebyDeeby\Db\Service\EditionsReleaseDateService;
use GeebyDeeby\Db\Service\ItemsAdaptationService;
use GeebyDeeby\Db\Service\ItemsAltTitleService;
use GeebyDeeby\Db\Service\ItemsAttributesValueService;
use GeebyDeeby\Db\Service\ItemsBibliographyService;
use GeebyDeeby\Db\Service\ItemsCreatorService;
use GeebyDeeby\Db\Service\ItemsDescriptionService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\ItemsFileService;
use GeebyDeeby\Db\Service\ItemsInCollectionService;
use GeebyDeeby\Db\Service\ItemsLinkService;
use GeebyDeeby\Db\Service\ItemsRelationshipsValueService;
use GeebyDeeby\Db\Service\ItemsReviewService;
use GeebyDeeby\Db\Service\ItemsTagService;
use GeebyDeeby\Db\Service\ItemsTranslationService;
use GeebyDeeby\Db\Service\SeriesService;

use function is_object;

/**
 * Abstract item entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractItemEntityAction extends AbstractEditionEntityAction implements PermissionCheckingInterface
{
    use PermissionCheckingTrait;

    /**
     * Initialize the action.
     */
    protected function init(): void
    {
        // No special permission is required to access this action; we just want the user object injected.
        $this->requiredPermission = null;
    }

    /**
     * Get view template parameters for a item (or return null if not found).
     *
     * @param array $extras Extra parameters to send to view
     */
    protected function getItemTemplateParams(array $extras = []): ?array
    {
        $id = $this->getRouteParam('id');
        $entity = ($id === null) ? null : $this->dbServiceManager->get(ItemService::class)->getByPrimaryKey($id);
        if (!is_object($entity)) {
            return null;
        }
        return [
            'item' => $entity->toArray(),
            'editionAttributes' => $this->dbServiceManager->get(EditionsAttributesValueService::class)
                ->getAttributesForItem($id),
            'itemAttributes' => $this->dbServiceManager->get(ItemsAttributesValueService::class)
                ->getAttributesForItem($id),
            'relationshipsValues' => $this->dbServiceManager->get(ItemsRelationshipsValueService::class)
                ->getRelationshipsForItem($id),
        ] + $extras;
    }

    /**
     * Get edition-specific relationships for the view.
     *
     * @param int $id Item id
     */
    protected function getEditionRelationships(int $id): array
    {
        $params = [
            'creators' => $this->dbServiceManager->get(ItemsCreatorService::class)->getCreatorsForItem($id),
            'credits' => $this->dbServiceManager->get(EditionsCreditService::class)->getCreditsForItem($id),
            'images' => $this->dbServiceManager->get(EditionsImageService::class)->getImagesForItem($id),
            'series' => $this->dbServiceManager->get(SeriesService::class)->getSeriesForItem($id, true, true),
            'platforms' => $this->dbServiceManager->get(EditionsPlatformService::class)->getPlatformsForItem($id),
        ];
        // Contains/containedIn are item-level relationships (see getItemRelationships below), while children/parents
        // are edition-level relationships. These are very similar, but the edition relationships are preferred and
        // more valuable.
        $itemService = $this->dbServiceManager->get(ItemService::class);
        $params['children'] = $itemService->getItemChildren($id);
        $params['parents'] = $itemService->getItemParents($id);

        $params['publishers'] = $this->dbServiceManager->get(EditionService::class)->getPublishersForItem($id);
        $params['dates'] = $this->dbServiceManager->get(EditionsReleaseDateService::class)->getDatesForItem($id);
        $params['isbns'] = $this->dbServiceManager->get(EditionsIsbnService::class)->getISBNsForItem($id);
        $params['codes'] = $this->dbServiceManager->get(EditionsProductCodeService::class)->getProductCodesForItem($id);
        $params['oclcNumbers'] = $this->dbServiceManager->get(EditionsOclcNumberService::class)
            ->getOCLCNumbersForItem($id);
        $params['fullText'] = $this->dbServiceManager->get(EditionsFullTextService::class)
            ->getFullTextForItem($id);
        $params['fullTextAttributes'] = $this->getFullTextAttributes($params['fullText']);
        return $params;
    }

    /**
     * Get item-specific relationships for the view.
     *
     * @param int $id Item id
     */
    protected function getItemRelationships(int $id): array
    {
        $params = [
            'altTitles' => $this->dbServiceManager->get(ItemsAltTitleService::class)->getAltTitles($id),
            'tags' => $this->dbServiceManager->get(ItemsTagService::class)->getTagsForItem($id),
        ];
        $collections = $this->dbServiceManager->get(ItemsInCollectionService::class);
        $params['contains'] = $collections->getItemsForCollection($id);
        $params['containedIn'] = $collections->getCollectionsForItem($id);
        $trans = $this->dbServiceManager->get(ItemsTranslationService::class);
        $adapt = $this->dbServiceManager->get(ItemsAdaptationService::class);
        // The variable/function names are a bit unintuitive here -- $view->translatedInto is a list of works that $id
        // was translated into; we obtain these by calling $trans->getTranslatedFrom(), which gives us a list of works
        // that $id was translated from.
        $params['translatedInto'] = $trans->getTranslatedFrom($id, true);
        $params['translatedFrom'] = $trans->getTranslatedInto($id, true);
        $params['adaptedInto'] = $adapt->getAdaptedFrom($id);
        $params['adaptedFrom'] = $adapt->getAdaptedInto($id);
        $params['descriptions'] = $this->dbServiceManager->get(ItemsDescriptionService::class)->getDescriptions($id);
        $reviews = $this->dbServiceManager->get(ItemsReviewService::class);
        $params['reviews'] = $reviews->getReviewsForItem($id);
        $params['userHasReview'] = $this->user ? (bool)$reviews->getByUserAndItem($this->user, $id) : false;
        $collections = $this->dbServiceManager->get(CollectionService::class);
        $params['buyers'] = $collections->getForItem($id, 'want');
        $params['owners'] = $collections->getForItem($id, 'have');
        $params['sellers'] = $collections->getForItem($id, 'extra');
        $params['files'] = $this->dbServiceManager->get(ItemsFileService::class)->getFilesForItem($id);
        $params['bibliography'] = $this->dbServiceManager->get(ItemsBibliographyService::class)
            ->getItemsDescribingItem($id);
        $params['links'] = $this->dbServiceManager->get(ItemsLinkService::class)->getLinksForItem($id);
        $params['editions'] = $this->dbServiceManager->get(EditionService::class)->getEditionsForItem($id, true);
        return $params;
    }

    /**
     * Get view parameters populated with item-specific details (or return null if the item is not found).
     *
     * @param bool $includeEditionData Include edition data?
     */
    public function getItemTemplateParamsWithExtraDetails(bool $includeEditionData = true): ?array
    {
        $params = $this->getItemTemplateParams();
        if (!$params) {
            return null;
        }
        $id = $params['item']['Item_ID'];
        if ($includeEditionData) {
            $params = array_merge($params, $this->getEditionRelationships($id));
        }
        return array_merge($params, $this->getItemRelationships($id));
    }
}
