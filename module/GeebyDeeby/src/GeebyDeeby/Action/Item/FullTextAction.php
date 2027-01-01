<?php

/**
 * List items with full text action.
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

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\EditionsFullTextService;
use GeebyDeeby\Db\Service\FullTextSourceService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * List items with full text action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class FullTextAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param FullTextSourceService   $fullTextSourceService   Full text source database service
     * @param EditionsFullTextService $editionsFullTextService Editions full text database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected FullTextSourceService $fullTextSourceService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsFullTextService $editionsFullTextService,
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
        $fuzzy = $this->getQueryParam('fuzzy', false);
        $rawSource = $this->getQueryParam('source');
        $source = empty($rawSource) ? null : $rawSource;
        $params = compact('fuzzy', 'source');
        $params['sources'] = $this->fullTextSourceService->getList();
        $params['fulltext'] = $this->editionsFullTextService->getItemsWithFullText(null, $fuzzy, $source);
        return $this->renderTemplate($request, $response, $params);
    }
}
