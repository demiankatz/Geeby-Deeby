<?php

/**
 * Edit item entity action.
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

namespace GeebyDeeby\Action\EditItem;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Entity\ItemEntityInterface;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\FullTextSourceService;
use GeebyDeeby\Db\Service\ItemsAdaptationService;
use GeebyDeeby\Db\Service\ItemsAltTitleService;
use GeebyDeeby\Db\Service\ItemsAttributeService;
use GeebyDeeby\Db\Service\ItemsAttributesValueService;
use GeebyDeeby\Db\Service\ItemsBibliographyService;
use GeebyDeeby\Db\Service\ItemsCreatorService;
use GeebyDeeby\Db\Service\ItemsDescriptionService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\ItemsInCollectionService;
use GeebyDeeby\Db\Service\ItemsRelationshipService;
use GeebyDeeby\Db\Service\ItemsRelationshipsValueService;
use GeebyDeeby\Db\Service\ItemsTagService;
use GeebyDeeby\Db\Service\ItemsTranslationService;
use GeebyDeeby\Db\Service\MaterialTypeService;
use GeebyDeeby\Db\Service\PeopleBibliographyService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\RoleService;
use GeebyDeeby\Db\Service\SeriesBibliographyService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit item entity action.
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
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     * @param Articles             $articlesHelper   Articles helper
     */
    public function __construct(
        PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        ?UserEntityInterface $user,
        protected Articles $articlesHelper
    ) {
        parent::__construct($dbServiceManager, $user);
    }

    /**
     * Save attributes for the current edition.
     *
     * @param int   $itemId  Item ID
     * @param array $attribs Attribute values
     */
    protected function saveAttributes(int $itemId, array $attribs): void
    {
        $service = $this->dbServiceManager->get(ItemsAttributesValueService::class);
        // Delete old values:
        $service->deleteByItem($itemId);
        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setItem($itemId)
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
            'name' => 'setItemName',
            'errata' => 'setErrata',
            'thanks' => 'setThanks',
            'material' => 'setMaterialType',
        ];
        return $this->handleGenericItem(
            $request,
            $response,
            ItemService::class,
            $assignMap,
            'item',
            nonAjaxShowTemplate: 'geeby-deeby/edititem/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $existingParams): array {
                $params = [
                    'roles' => $this->dbServiceManager->get(RoleService::class)->getList(),
                    'fullTextSources' => $this->dbServiceManager->get(FullTextSourceService::class)->getList(),
                    'relationships' => $this->dbServiceManager->get(ItemsRelationshipService::class)->getOptionList(),
                ];
                if ($item = $existingParams['affectedEntity'] ?? null) {
                    if ($itemId = $item->getId()) {
                        $params['adaptedInto'] = $this->dbServiceManager->get(ItemsAdaptationService::class)
                            ->getAdaptedFrom($itemId);
                        $params['adaptedFrom'] = $this->dbServiceManager->get(ItemsAdaptationService::class)
                            ->getAdaptedInto($itemId);
                        $params['creators'] = $this->dbServiceManager->get(ItemsCreatorService::class)
                            ->getCreatorsForItem($itemId);
                        $params['credits'] = $this->dbServiceManager->get(EditionsCreditService::class)
                            ->getCreditsForItem($itemId, true);
                        $params['itemsBib'] = $this->dbServiceManager->get(ItemsBibliographyService::class)
                            ->getItemsDescribedByItem($itemId);
                        $params['peopleBib'] = $this->dbServiceManager->get(PeopleBibliographyService::class)
                            ->getPeopleDescribedByItem($itemId);
                        $params['seriesBib'] = $this->dbServiceManager->get(SeriesBibliographyService::class)
                            ->getSeriesDescribedByItem($itemId);
                        $params['item_list'] = $this->dbServiceManager->get(ItemsInCollectionService::class)
                            ->getItemsForCollection($itemId);
                        $params['translatedInto'] = $this->dbServiceManager->get(ItemsTranslationService::class)
                            ->getTranslatedFrom($itemId);
                        $params['descriptions'] = $this->dbServiceManager->get(ItemsDescriptionService::class)
                            ->getDescriptions($itemId);
                        $params['tags'] = $this->dbServiceManager->get(ItemsTagService::class)
                            ->getTagsForItem($itemId);
                        $params['item_alt_titles'] = $this->dbServiceManager->get(ItemsAltTitleService::class)
                            ->getAltTitles($itemId);
                        $params['relationshipsValues'] = $this->dbServiceManager
                            ->get(ItemsRelationshipsValueService::class)->getRelationshipsForItem($itemId);
                        $params['translatedFrom'] = $this->dbServiceManager->get(ItemsTranslationService::class)
                            ->getTranslatedInto($itemId);
                        $params['editions'] = $this->dbServiceManager->get(EditionService::class)
                            ->getEditionsForItem($itemId);
                    }
                }
                return $params;
            },
            showExtraParamsCallback: function (array $params): array {
                $extraParams = [
                    'materials' => $this->dbServiceManager->get(MaterialTypeService::class)->getList(),
                ];
                // Add attribute details if we have an Item_ID.
                if ($itemId = $params['affectedEntity']?->getId()) {
                    $extraParams['attributes']
                        = $this->dbServiceManager->get(ItemsAttributeService::class)->getList();
                    $attributeValues = [];
                    $values = $this->dbServiceManager->get(ItemsAttributesValueService::class)
                        ->getAttributesForItem($itemId);
                    foreach ($values as $current) {
                        $attributeValues[$current['Items_Attribute_ID']] = $current['Items_Attribute_Value'];
                    }
                    $extraParams['attributeValues'] = $attributeValues;
                }
                return $extraParams;
            },
            extraSaveProcessingCallback: function (ItemEntityInterface $entity): void {
                if (!($itemId = $entity->getId())) {
                    // If this is a new entity, we may need to persist it so it has an ID for us to use:
                    $this->dbServiceManager->get(ItemService::class)->persistEntity($entity);
                    if (!($itemId = $entity->getId())) {
                        throw new \Exception('Unexpected missing item ID');
                    }
                }
                if ($attribs = $this->getPostParam('attribs')) {
                    $this->saveAttributes($entity->getId(), $attribs);
                }
                if ($editionID = $this->getPostParam('edition_id', false)) {
                    $editionService = $this->dbServiceManager->get(EditionService::class);
                    $parentEdition = $editionService->getByPrimaryKey($editionID);
                    $newEdition = $editionService->createEntity()
                        ->setEditionName($parentEdition->getEditionName())
                        ->setItem($itemId)
                        ->setSeries($parentEdition->getSeries())
                        ->setLength($this->getPostParam('len'))
                        ->setEndings($this->getPostParam('endings'))
                        ->setParentEdition($parentEdition);
                    $editionService->persistEntity($newEdition);
                } elseif ($seriesID = $this->getPostParam('series_id', false)) {
                    $series = $this->dbServiceManager->get(SeriesService::class)->getByPrimaryKey($seriesID);
                    $edName = $this->articlesHelper->articleAwareAppend($series->getSeriesName(), ' edition');
                    $editionService = $this->dbServiceManager->get(EditionService::class);
                    $newEdition = $editionService->createEntity()
                        ->setEditionName($edName)
                        ->setItem($itemId)
                        ->setSeries($series)
                        ->setLength($this->getPostParam('len'))
                        ->setEndings($this->getPostParam('endings'));
                    $editionService->persistEntity($newEdition);
                }
            }
        );
    }
}
