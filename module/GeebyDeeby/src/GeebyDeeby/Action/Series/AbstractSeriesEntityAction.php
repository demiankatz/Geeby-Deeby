<?php

/**
 * Abstract series entity action.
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

namespace GeebyDeeby\Action\Series;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\LanguageService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\Db\Service\SeriesAttributesValueService;
use GeebyDeeby\Db\Service\SeriesBibliographyService;
use GeebyDeeby\Db\Service\SeriesCategoryService;
use GeebyDeeby\Db\Service\SeriesFileService;
use GeebyDeeby\Db\Service\SeriesLinkService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use GeebyDeeby\Db\Service\SeriesRelationshipsValueService;
use GeebyDeeby\Db\Service\SeriesReviewService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\Db\Service\SeriesTranslationService;
use GeebyDeeby\ServiceManager\Factory\Autowire;

use function is_object;

/**
 * Abstract series entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractSeriesEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service manager
     * @param Articles             $articlesHelper   Articles helper
     * @param ?UserEntityInterface $user             Current logged-in user (or null if none)
     * @param bool                 $groupByMaterial  Should contents be grouped by material type?
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        protected Articles $articlesHelper,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user,
        #[Autowire(service: 'Config', path: 'geeby-deeby/groupSeriesByMaterialType', default: true)]
        protected bool $groupByMaterial
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a series (or return null if not found).
     *
     * @param array $extras Extra parameters to send to view
     */
    protected function getSeriesTemplateParams(array $extras = []): ?array
    {
        $id = $this->getRouteParam('id');
        $entity = (null === $id)
            ? null : $this->dbServiceManager->get(SeriesService::class)->getByPrimaryKey((int)$id);
        if (!is_object($entity)) {
            return null;
        }
        $extras['seriesAttributes'] = $this->dbServiceManager->get(SeriesAttributesValueService::class)
            ->getAttributesForSeries($id);
        $extras['relationshipsValues'] = $this->dbServiceManager->get(SeriesRelationshipsValueService::class)
            ->getRelationshipsForSeries($id);
        return ['series' => $entity->toArray()] + $extras;
    }

    /**
     * Get view parameters populated with series-specific details (or return null if the series is not found).
     */
    public function getSeriesTemplateParamsWithExtraDetails(): ?array
    {
        $params = $this->getSeriesTemplateParams();
        if ($params === null) {
            return null;
        }
        $id = $params['series']['Series_ID'];
        $params['altTitles'] = $this->dbServiceManager->get(SeriesAltTitleService::class)->getAltTitles($id);
        $params['categories'] = $this->dbServiceManager->get(SeriesCategoryService::class)
            ->getCategoriesForSeries($id);
        $params['groupByMaterial'] = $this->groupByMaterial;
        $params['items'] = $this->dbServiceManager->get(ItemService::class)
            ->getItemsForSeries($id, true, $this->groupByMaterial);
        $params['language'] = $this->dbServiceManager->get(LanguageService::class)
            ->getByPrimaryKey($params['series']['Language_ID']);
        $params['publishers'] = $this->dbServiceManager->get(SeriesPublisherService::class)
            ->getPublishersForSeries($id);
        $trans = $this->dbServiceManager->get(SeriesTranslationService::class);
        // The variable/function names are a bit unintuitive here -- $translatedInto is a list of series that $id was
        // translated into; we obtain these by calling $trans->getTranslatedFrom(), which gives us a list of series
        // that $id was translated from.
        $params['translatedInto'] = $trans->getTranslatedFrom($id, true);
        $params['translatedFrom'] = $trans->getTranslatedInto($id, true);
        $params['files'] = $this->dbServiceManager->get(SeriesFileService::class)->getFilesForSeries($id);
        $params['bibliography'] = $this->dbServiceManager->get(SeriesBibliographyService::class)
            ->getItemsDescribingSeries($id);
        $params['links'] = $this->dbServiceManager->get(SeriesLinkService::class)->getLinksForSeries($id);
        $reviews = $this->dbServiceManager->get(SeriesReviewService::class);
        $params['comments'] = $reviews->getReviewsForSeries($id);
        $params['userHasComment'] = $this->user ? (bool)$reviews->getByUserAndSeries($this->user, $id) : false;

        return $params;
    }
}
