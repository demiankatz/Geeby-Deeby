<?php

/**
 * Series index action.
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

use GeebyDeeby\Action\AbstractRdfRedirectAction;
use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\ActionHelper\RedirectHelper;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function in_array;

/**
 * Series index action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractRdfRedirectAction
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
        $id = $this->getRouteParam('id');
        if (null === $id) {
            $mediaFormat = $this->getRequestedMediaFormat($request) ?? 'text/html';
            $action = $mediaFormat !== 'text/html' ? 'RDF' : 'List';
            $response = $this->getHelper(RedirectHelper::class)->redirectToRoute(
                $response,
                'series',
                ['id' => $action],
                ['query' => $request->getQueryParams()]
            );
            return $response->withStatus(303);
        }
        if (in_array($id, ['List', 'RDF', 'Comments', 'New'])) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'series/' . strtolower($id));
        }
        return $this->performRdfRedirect($request, $response, 'series');
    }
}
