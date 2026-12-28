<?php

/**
 * Abstract base class for RDF redirect actions.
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

namespace GeebyDeeby\Action;

use GeebyDeeby\ActionHelper\RedirectHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Abstract base class for RDF redirect actions.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractRdfRedirectAction extends AbstractAction
{
    /**
     * Perform a 303 redirect for RDF display.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     * @param string                 $route    Target route
     * @param string                 $idParam  Route parameter containing ID
     */
    protected function performRdfRedirect(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $route,
        string $idParam = 'id'
    ): ResponseInterface {
        $mediaFormat = $this->getRequestedMediaFormat($request) ?? 'text/html';
        $action = $mediaFormat !== 'text/html' ? 'RDF' : 'Show';
        $id = $this->getRouteParam($idParam);
        return $this->getHelper(RedirectHelper::class)->redirectToRoute(
            $response,
            $route,
            ['action' => $action, $idParam => $id],
            $request->getQueryParams()
        )->withStatus(303);
    }
}
