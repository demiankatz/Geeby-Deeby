<?php

/**
 * Action helper for redirecting requests.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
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
 * @package  Action_Helper
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\ActionHelper;

use GeebyDeeby\Http\RouteHelper;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use GeebyDeeby\Session\Helper\FollowupHelper;
use Laminas\Mvc\Controller\Plugin\Forward;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Action helper for redirecting requests.
 *
 * @category GeebyDeeby
 * @package  Action_Helper
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RedirectHelper implements HelperInterface
{
    /**
     * Constructor.
     *
     * @param RouteHelper    $routeHelper    Route helper
     * @param FollowupHelper $followupHelper Followup helper
     * @param ForwardHelper  $forwardHelper  Forward helper
     */
    #[Autowire]
    public function __construct(
        protected RouteHelper $routeHelper,
        protected FollowupHelper $followupHelper,
        protected ForwardHelper $forwardHelper
    ) {
    }

    /**
     * Get a redirect response for a URL.
     *
     * @param ResponseInterface $response Response
     * @param string            $url      URL
     */
    public function redirectToUrl(
        ResponseInterface $response,
        string $url
    ): ResponseInterface {
        return $response->withStatus(302)
            ->withHeader('Location', $url);
    }

    /**
     * Get a redirect response for a route.
     *
     * @param ResponseInterface $response    Response
     * @param string            $name        Name of the route
     * @param array             $routeParams Path parameters
     * @param array             $queryParams Query parameters
     */
    public function redirectToRoute(
        ResponseInterface $response,
        string $name,
        array $routeParams = [],
        array $queryParams = []
    ): ResponseInterface {
        $url = $this->routeHelper->getUrlFromRoute($name, $routeParams, $queryParams);
        return $this->redirectToUrl($response, $url);
    }

    /**
     * Return a response that redirects to Account/Home with any further redirects disabled.
     *
     * @param ResponseInterface $response Response
     */
    public function getNonRedirectingAccountHomeRedirect(ResponseInterface $response): ResponseInterface
    {
        return $this->redirectToRoute($response, 'account-home', queryParams: ['redirect' => 0]);
    }

    /**
     * Redirect the user to the login screen.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     * @param array                  $extras   Associative array of extra fields to store
     * @param bool                   $forward  True to forward, false to redirect
     */
    public function forceLogin(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $extras = [],
        bool $forward = true
    ): ResponseInterface {
        $this->followupHelper->store($extras);

        // Set a flag indicating that we are forcing login:
        $body = $request->getParsedBody();
        $body['forcingLogin'] = true;
        $request = $request->withParsedBody($body);

        return $forward
            ? $this->forwardHelper->forwardTo($request, $response, 'index/login')
            : $this->redirectToRoute($response, 'login');
    }
}
