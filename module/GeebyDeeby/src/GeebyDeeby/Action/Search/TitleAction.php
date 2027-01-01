<?php

/**
 * Title search action.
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

namespace GeebyDeeby\Action\Search;

use GeebyDeeby\Db\Service\ItemsAltTitleService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\Db\Service\SeriesService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Title search action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class TitleAction extends AbstractSearchAction
{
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
        // We expect to have been forwarded here by IndexAction, which should have set the global query.
        // Rather than tokenizing, we'll do a substring search after normalizing for leading articles:
        $q = $this->articlesHelper->stripLeadingArticles($this->globals['query'] ?? '');
        $tokens = [$q];
        $series = $this->dbServiceManager->get(SeriesService::class)->keywordSearch($tokens);
        $seriesAltTitles = $this->dbServiceManager->get(SeriesAltTitleService::class)->keywordSearch($tokens);
        $items = $this->dbServiceManager->get(ItemService::class)->keywordSearch($tokens);
        $itemsAltTitles = $this->dbServiceManager->get(ItemsAltTitleService::class)->keywordSearch($tokens);
        return $this->renderTemplate(
            $request,
            $response,
            compact('series', 'seriesAltTitles', 'items', 'itemsAltTitles')
        );
    }
}
