<?php

/**
 * Log out action.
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

namespace GeebyDeeby\Action\Index;

use GeebyDeeby\Action\AbstractAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Laminas\Authentication\AuthenticationService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Log out action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class LogoutAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param AuthenticationService $authenticationService Authentication service
     */
    #[Autowire]
    public function __construct(
        protected AuthenticationService $authenticationService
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
        $this->authenticationService->clearIdentity();
        $referer = $request->getHeaderLine('Referer');
        $redirectHelper = $this->getHelper(RedirectHelper::class);
        return empty($referer)
            ? $redirectHelper->redirectToRoute($response, 'home')
            : $redirectHelper->redirectToUrl($response, $referer);
    }
}
