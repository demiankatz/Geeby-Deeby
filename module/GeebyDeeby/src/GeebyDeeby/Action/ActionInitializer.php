<?php

/**
 * Action initializer.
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
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Action;

use GeebyDeeby\ActionHelper\PluginManager as HelperPluginManager;
use GeebyDeeby\Application\CurrentContext;
use GeebyDeeby\Http\RouteHelper;
use GeebyDeeby\Http\ServerUrlHelper;
use GeebyDeeby\View\Renderer\TemplateRendererInterface;
use Laminas\ServiceManager\Initializer\InitializerInterface;
use Psr\Container\ContainerInterface;

/**
 * Action initializer.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ActionInitializer implements InitializerInterface
{
    /**
     * Given an instance and a Service Manager, initialize the instance.
     *
     * @param ContainerInterface $container Service manager
     * @param object             $instance  Instance to initialize
     *
     * @return object
     */
    public function __invoke(ContainerInterface $container, $instance)
    {
        if ($instance instanceof ActionInterface) {
            $instance->setRouteHelper($container->get(RouteHelper::class))
                ->setServerUrlHelper($container->get(ServerUrlHelper::class))
                ->setHelperPluginManager($container->get(HelperPluginManager::class));
            if ($instance instanceof AbstractTemplateRenderingAction) {
                $instance->setTemplateRenderer($container->get(TemplateRendererInterface::class));
            }
            if ($instance instanceof PermissionCheckingInterface) {
                $instance->setIdentity($container->get(CurrentContext::class)->get('CurrentUser'));
            }
        }
        return $instance;
    }
}
