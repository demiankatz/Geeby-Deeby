<?php

/**
 * Reviews action.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012-2026.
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

namespace GeebyDeeby\Action\Reviews;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\ItemsReviewService;
use GeebyDeeby\Db\Service\SeriesReviewService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Reviews action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ListAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param ItemsReviewService  $itemsReviewService  Item review database service
     * @param SeriesReviewService $seriesReviewService Series review database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected ItemsReviewService $itemsReviewService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesReviewService $seriesReviewService,
    ) {
    }

    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        return $this->renderTemplate(
            $request,
            $response,
            [
                'reviews' => $this->itemsReviewService->getRecentItemReviews(),
                'comments' => $this->seriesReviewService->getRecentSeriesComments(),
            ]
        );
    }
}
