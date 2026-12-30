<?php

/**
 * Category index action.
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

namespace GeebyDeeby\Action\Category;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\Db\Service\CategoryService;
use GeebyDeeby\Db\Service\SeriesCategoryService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_object;

/**
 * Category index action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param CategoryService       $categoryService       Category database service
     * @param SeriesCategoryService $seriesCategoryService Series category database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected CategoryService $categoryService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesCategoryService $seriesCategoryService
    ) {
        parent::__construct();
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
        $id = $this->getRouteParam('id');
        $entity = (null === $id) ? null : $this->categoryService->getByPrimaryKey((int)$id);
        if (!is_object($entity)) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'category/notfound');
        }
        return $this->renderTemplate(
            $request,
            $response,
            [
                'category' => $entity->toArray(),
                'series' => $this->seriesCategoryService->getSeriesForCategory($id),
            ]
        );
    }
}
