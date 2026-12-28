<?php

/**
 * Action helper for forwarding requests.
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

use GeebyDeeby\Action\ActionConfigManager;
use GeebyDeeby\Action\PluginManager as ActionPluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Action helper for forwarding requests.
 *
 * @category GeebyDeeby
 * @package  Action_Helper
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ForwardHelper implements HelperInterface
{
    /**
     * Constructor.
     *
     * @param ActionPluginManager $actionPluginManager Action plugin manager
     * @param ActionConfigManager $actionConfigManager Action configuration manager
     */
    #[Autowire]
    public function __construct(
        protected ActionPluginManager $actionPluginManager,
        protected ActionConfigManager $actionConfigManager,
    ) {
    }

    /**
     * Forward the request to another action.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     * @param string                 $actionId Action ('category/action')
     */
    public function forwardTo(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $actionId
    ): ResponseInterface {
        if (!$this->actionPluginManager->has($actionId)) {
            throw new \InvalidArgumentException("Unknown action '$actionId'");
        }
        $action = $this->actionPluginManager->get($actionId);
        $this->actionConfigManager->applyActionConfig($action, actionIdentifier: $actionId);
        return $action(
            $request->withAttribute('action-id', $actionId),
            $response
        );
    }
}
