<?php

/**
 * Edit series entity action.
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

namespace GeebyDeeby\Action\EditSeries;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Entity\CategoryEntityInterface;
use GeebyDeeby\Db\Entity\SeriesEntityInterface;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\CategoryService;
use GeebyDeeby\Db\Service\CountryService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\LanguageService;
use GeebyDeeby\Db\Service\MaterialTypeService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\Db\Service\SeriesAttributeService;
use GeebyDeeby\Db\Service\SeriesAttributesValueService;
use GeebyDeeby\Db\Service\SeriesCategoryService;
use GeebyDeeby\Db\Service\SeriesMaterialTypeService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use GeebyDeeby\Db\Service\SeriesRelationshipService;
use GeebyDeeby\Db\Service\SeriesRelationshipsValueService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\Db\Service\SeriesTranslationService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit series entity action.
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
     * @param bool                 $groupByMaterial  Should we group series entries by material type?
     */
    public function __construct(
        PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        ?UserEntityInterface $user,
        #[Autowire(service: 'Config', path: 'geeby-deeby/groupSeriesByMaterialType', default: true)]
        protected bool $groupByMaterial
    ) {
        parent::__construct($dbServiceManager, $user);
    }

    /**
     * Save attributes for the current series.
     *
     * @param int   $seriesId Series ID
     * @param array $attribs  Attribute values
     */
    protected function saveAttributes(int $seriesId, array $attribs): void
    {
        $service = $this->dbServiceManager->get(SeriesAttributesValueService::class);
        // Delete old values:
        $service->deleteBySeries($seriesId);
        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setSeries($seriesId)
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
            'name' => 'setSeriesName',
            'desc' => 'setDescription',
            'lang' => 'setLanguage',
        ];
        return $this->handleGenericItem(
            $request,
            $response,
            SeriesService::class,
            $assignMap,
            'series',
            nonAjaxShowTemplate: 'geeby-deeby/editseries/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $existingParams): array {
                $params = [
                    'materials' => $this->dbServiceManager->get(MaterialTypeService::class)->getList(),
                    'countries' => $this->dbServiceManager->get(CountryService::class)->getList(),
                    'categories' => $this->dbServiceManager->get(CategoryService::class)->getList(),
                    'relationships' => $this->dbServiceManager->get(SeriesRelationshipService::class)->getOptionList(),
                ];
                if ($series = $existingParams['affectedEntity'] ?? null) {
                    if ($seriesId = $series->getId()) {
                        $seriesTranslationService = $this->dbServiceManager->get(SeriesTranslationService::class);
                        $params['item_list'] = $this->dbServiceManager->get(ItemService::class)
                            ->getItemsForSeries($seriesId, true, $this->groupByMaterial);
                        $params['series_alt_titles'] = $this->dbServiceManager->get(SeriesAltTitleService::class)
                            ->getAltTitles($seriesId);
                        $params['series_materials'] = $this->dbServiceManager->get(SeriesMaterialTypeService::class)
                            ->getMaterialTypesForSeries($seriesId);
                        $params['series_publishers'] = $this->dbServiceManager->get(SeriesPublisherService::class)
                            ->getPublishersForSeries($seriesId);
                        $params['relationshipsValues'] = $this->dbServiceManager
                            ->get(SeriesRelationshipsValueService::class)->getRelationshipsForSeries($seriesId);
                        $params['translatedInto'] = $seriesTranslationService->getTranslatedFrom($seriesId);
                        $params['translatedFrom'] = $seriesTranslationService->getTranslatedInto($seriesId);
                        $params['selectedCategories'] = array_map(
                            fn (CategoryEntityInterface $c): int => $c->getId(),
                            $this->dbServiceManager->get(SeriesCategoryService::class)
                                ->getCategoriesForSeries($seriesId),
                        );
                    }
                }
                return $params;
            },
            showExtraParamsCallback: function (array $params): array {
                $extraParams = [
                    'languages' => $this->dbServiceManager->get(LanguageService::class)->getList(),
                    'attributes' => $this->dbServiceManager->get(SeriesAttributeService::class)->getList(),
                ];
                // Add attribute details if we have a Series_ID.
                if ($seriesId = $params['affectedEntity']?->getId()) {
                    $extraParams['attributes']
                        = $this->dbServiceManager->get(SeriesAttributeService::class)->getList();
                    $attributeValues = [];
                    $values = $this->dbServiceManager->get(SeriesAttributesValueService::class)
                        ->getAttributesForSeries($seriesId);
                    foreach ($values as $current) {
                        $attributeValues[$current['Series_Attribute_ID']] = $current['Series_Attribute_Value'];
                    }
                    $extraParams['attributeValues'] = $attributeValues;
                }
                return $extraParams;
            },
            extraSaveProcessingCallback: function (SeriesEntityInterface $entity): void {
                if (!($seriesId = $entity->getId())) {
                    // If this is a new entity, we may need to persist it so it has an ID for us to use:
                    $this->dbServiceManager->get(SeriesService::class)->persistEntity($entity);
                    if (!($seriesId = $entity->getId())) {
                        throw new \Exception('Unexpected missing series ID');
                    }
                }
                if ($attribs = $this->getPostParam('attribs')) {
                    $this->saveAttributes($seriesId, $attribs);
                }
            }
        );
    }
}
