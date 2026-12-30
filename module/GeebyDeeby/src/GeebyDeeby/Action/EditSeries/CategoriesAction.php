<?php

/**
 * Edit series categories action.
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

use Exception;
use GeebyDeeby\Action\AbstractAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\SeriesCategoryService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit series categories action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CategoriesAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param SeriesCategoryService $seriesCategoryService Series category database service
     * @param ?UserEntityInterface  $user                  Current logged-in user (if any)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesCategoryService $seriesCategoryService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user,
    ) {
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
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $series = $this->getRouteParam('id');
            $categories = $this->getPostParam('categories', []);
            try {
                $this->seriesCategoryService->setCategoriesForSeries($series, $categories);
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }
        return $this->jsonDie($response, 'Unexpected action');
    }
}
