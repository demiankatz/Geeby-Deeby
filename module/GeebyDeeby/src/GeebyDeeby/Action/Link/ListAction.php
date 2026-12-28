<?php

/**
 * Link list action.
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

namespace GeebyDeeby\Action\Link;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\LinkService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Link list action.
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
     * @param array       $groups      Link grouping configuration
     * @param LinkService $linkService Link database service
     */
    public function __construct(
        #[Autowire(service: 'Config', path: 'geeby-deeby/link_groups', default: [])]
        protected array $groups,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected LinkService $linkService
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
        // Get link group configuration:
        $extra = $this->getRouteParam('extra');
        $group = ($extra && isset($this->groups[$extra]))
            ? $this->groups[$extra] : false;

        // Retrieve the relevant links:
        $links = $this->linkService->getListByType($group['typeMatch'] ?? null);

        // Send back the details:
        $params = [
            'links' => $links,
            'title' => $group['title'] ?? 'Link List',
            'desc' => $group['desc'] ?? '',
            'typeTrim' => $group['typeTrim'] ?? 0,
        ];
        return $this->renderTemplate($request, $response, $params);
    }
}
