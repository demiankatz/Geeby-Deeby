<?php

/**
 * Series show full text action.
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

use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\Db\Service\EditionsFullTextService;
use GeebyDeeby\Db\Service\FullTextSourceService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Series show full text action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class FullTextAction extends AbstractSeriesEntityAction
{
    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $this->getSeriesTemplateParams();
        if (!$params) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'series/notfound');
        }
        $params['fuzzy'] = $fuzzy = $this->getQueryParam('fuzzy', false);
        $rawSource = $this->getQueryParam('source');
        $params['source'] = $source = empty($rawSource) ? null : $rawSource;
        $seriesId = $params['series']['Series_ID'];
        $params['sources'] = $this->dbServiceManager->get(FullTextSourceService::class)->getList($seriesId);
        $params['fulltext'] = $this->dbServiceManager->get(EditionsFullTextService::class)
            ->getItemsWithFullText($seriesId, $fuzzy, $source);
        return $this->renderTemplate($request, $response, $params, 'geeby-deeby/item/fulltext');
    }
}
