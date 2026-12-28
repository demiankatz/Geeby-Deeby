<?php

/**
 * Plugin manager for current context information.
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
 * @package  Application
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Application;

use Closure;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\Http\RouteHelper;
use GeebyDeeby\Http\ServerUrlHelper;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Laminas\Authentication\AuthenticationService;
use Laminas\Session\ManagerInterface;

/**
 * Plugin manager for current context information.
 *
 * @category GeebyDeeby
 * @package  Application
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CurrentContext extends \GeebyDeeby\ServiceManager\AbstractValueContainer
{
    /**
     * Constructor.
     *
     * @param ServerUrlHelper  $serverUrlHelper    Server URL helper
     * @param RouteHelper      $routeHelper        Route helper
     * @param Closure          $authServiceFactory Autentication service factory callback
     * @param ManagerInterface $sessionManager     Session manager
     * @param UserService      $userService        User database service
     */
    #[Autowire]
    public function __construct(
        protected ServerUrlHelper $serverUrlHelper,
        protected RouteHelper $routeHelper,
        #[Autowire(service: AuthenticationService::class, lazyLoad: true)]
        protected Closure $authServiceFactory,
        protected ManagerInterface $sessionManager,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected UserService $userService,
    ) {
    }

    /**
     * Get absolute base URL.
     */
    protected function getValueAbsoluteBaseUrl(): string
    {
        return $this->serverUrlHelper->getUrlForPath($this->getValueBaseUrlPath());
    }

    /**
     * Get base path.
     */
    protected function getValueBaseUrlPath(): string
    {
        return $this->routeHelper->getUrlFromRoute('home');
    }

    /**
     * Get logged-in user.
     */
    protected function getValueCurrentUser(): ?UserEntityInterface
    {
        $authService = ($this->authServiceFactory)();
        if ($authService->hasIdentity()) {
            $id = $authService->getIdentity();
            if ($user = $this->userService->getByPrimaryKey($id)) {
                return $user;
            }
        }
        return null;
    }

    /**
     * Get session ID.
     */
    protected function getValueSessionId(): string
    {
        return $this->sessionManager->getId();
    }
}
