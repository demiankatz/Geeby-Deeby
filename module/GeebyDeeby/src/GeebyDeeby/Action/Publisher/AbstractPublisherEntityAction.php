<?php

/**
 * Abstract publisher entity action.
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

namespace GeebyDeeby\Action\Publisher;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\PublisherService;
use GeebyDeeby\Db\Service\PublishersUriService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use GeebyDeeby\ServiceManager\Factory\Autowire;

use function is_object;

/**
 * Abstract publisher entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractPublisherEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PublisherService       $publisherService       Publisher database service
     * @param SeriesPublisherService $seriesPublisherService Series publisher database service
     * @param PublishersUriService   $publishersUriService   Publishers URI database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected PublisherService $publisherService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesPublisherService $seriesPublisherService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected PublishersUriService $publishersUriService,
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a publisher (or return null if not found).
     */
    protected function getPublisherTemplateParams(): ?array
    {
        $id = $this->getRouteParam('id');
        $entity = (null === $id) ? null : $this->publisherService->getByPrimaryKey((int)$id);
        if (!is_object($entity)) {
            return null;
        }
        return [
            'publisher' => $entity->toArray(),
            'series' => $this->seriesPublisherService->getSeriesForPublisher($id),
            'uris' => $this->publishersUriService->getURIsForPublisher($id),
        ];
    }
}
