<?php

/**
 * Edit edition entity action.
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

namespace GeebyDeeby\Action\EditEdition;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Entity\EditionEntityInterface;
use GeebyDeeby\Db\Service\EditionsAttributeService;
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
use GeebyDeeby\Db\Service\FullTextSourceService;
use GeebyDeeby\Db\Service\ItemsAltTitleService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\PlatformService;
use GeebyDeeby\Db\Service\RoleService;
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use GeebyDeeby\Db\Service\SeriesService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractEditEntityAction
{
    /**
     * Save attributes for the current edition.
     *
     * @param int   $editionId Edition ID
     * @param array $attribs   Attribute values
     */
    protected function saveAttributes(int $editionId, array $attribs): void
    {
        $service = $this->dbServiceManager->get(EditionsAttributesValueService::class);
        // Delete old values:
        $service->deleteByEdition($editionId);
        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setEdition($editionId)
                    ->setAttribute((int)$id)
                    ->setValue($val);
                $service->persistEntity($entity);
            }
        }
    }

    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $assignMap = [
            'name' => 'setEditionName',
            'desc' => 'setDescription',
            'item_id' => 'setItem',
            'series_id' => 'setSeries',
            'volume' => 'setVolume',
            'position' => 'setPosition',
            'replacement_number' => 'setReplacementNumber',
            'len' => 'setLength',
            'endings' => 'setEndings',
            'parent_edition_id' => 'setParentEdition',
            'position_in_parent' => 'setPositionInParent',
            'extent_in_parent' => 'setExtentInParent',
            'item_display_order' => 'setItemDisplayOrder',
        ];
        return $this->handleGenericItem(
            $request,
            $response,
            EditionService::class,
            $assignMap,
            'edition',
            nonAjaxShowTemplate: 'geeby-deeby/editedition/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $existingParams): array {
                $params = [
                    'roles' => $this->dbServiceManager->get(RoleService::class)->getList(),
                    'fullTextSources' => $this->dbServiceManager->get(FullTextSourceService::class)->getList(),
                ];
                if ($edition = $existingParams['affectedEntity'] ?? null) {
                    if ($editionId = $edition->getId()) {
                        $params['credits'] = $this->dbServiceManager->get(EditionsCreditService::class)
                            ->getCreditsForEdition($editionId);
                        $params['images'] = $this->dbServiceManager->get(EditionsImageService::class)
                            ->getImagesForEdition($editionId);
                        $params['isbns'] = $this->dbServiceManager->get(EditionsIsbnService::class)
                            ->getISBNsForEdition($editionId);
                        $params['oclcNumbers'] = $this->dbServiceManager->get(EditionsOclcNumberService::class)
                            ->getOCLCNumbersForEdition($editionId);
                        $params['editionPlatforms'] = $this->dbServiceManager->get(EditionsPlatformService::class)
                            ->getPlatformsForEdition($editionId);
                        $params['platforms'] = $this->dbServiceManager->get(PlatformService::class)->getList();
                        $params['productCodes'] = $this->dbServiceManager->get(EditionsProductCodeService::class)
                            ->getProductCodesForEdition($editionId);
                        $params['releaseDates'] = $this->dbServiceManager->get(EditionsReleaseDateService::class)
                            ->getDatesForEdition($editionId);
                        $params['fullText'] = $this->dbServiceManager->get(EditionsFullTextService::class)
                            ->getFullTextForEdition($editionId);
                        $itemService = $this->dbServiceManager->get(ItemService::class);
                        $params['item_list'] = $itemService->getItemsForEdition($editionId);
                    }
                    $editionService = $this->dbServiceManager->get(EditionService::class);
                    $params['next'] = $editionService->getNextInSeries($edition);
                    $params['previous'] = $editionService->getPreviousInSeries($edition);
                }
                return $params;
            },
            showExtraParamsCallback: function (array $params): array {
                $extraParams = [];
                // Add attribute details if we have an Edition_ID.
                if ($editionId = $params['affectedEntity']?->getId()) {
                    $extraParams['attributes']
                        = $this->dbServiceManager->get(EditionsAttributeService::class)->getList();
                    $attributeValues = [];
                    $values = $this->dbServiceManager->get(EditionsAttributesValueService::class)
                        ->getAttributesForEdition($editionId);
                    foreach ($values as $current) {
                        $attributeValues[$current['Editions_Attribute_ID']] = $current['Editions_Attribute_Value'];
                    }
                    $extraParams['attributeValues'] = $attributeValues;
                }
                $itemService = $this->dbServiceManager->get(ItemService::class);

                // Add item/series details if necessary:
                if (!empty($itemId = $params['edition']['Item_ID'] ?? null)) {
                    $extraParams['item'] = $itemService->getByPrimaryKey($itemId);
                    $extraParams['itemAltTitles'] = $this->dbServiceManager->get(ItemsAltTitleService::class)
                        ->getAltTitles($itemId);
                }
                if (!empty($seriesId = $params['edition']['Series_ID'] ?? null)) {
                    $extraParams['series'] = $this->dbServiceManager->get(SeriesService::class)
                        ->getByPrimaryKey($seriesId);
                    $extraParams['seriesAltTitles'] = $this->dbServiceManager->get(SeriesAltTitleService::class)
                        ->getAltTitles($seriesId);
                    $extraParams['publishers'] = $this->dbServiceManager->get(SeriesPublisherService::class)
                        ->getPublishersForSeries($seriesId);
                }
                return $extraParams;
            },
            extraSaveProcessingCallback: function (EditionEntityInterface $entity): void {
                if ($attribs = $this->getPostParam('attribs')) {
                    if (!($editionId = $entity->getId())) {
                        // If this is a new entity, we may need to persist it so it has an ID for us to use:
                        $this->dbServiceManager->get(EditionService::class)->persistEntity($entity);
                        if (!($editionId = $entity->getId())) {
                            throw new \Exception('Unexpected missing edition ID');
                        }
                    }
                    $this->saveAttributes($editionId, $attribs);
                }
            }
        );
    }
}
