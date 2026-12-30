<?php

/**
 * Abstract base class for list editing actions.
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
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Abstract base class for list editing actions.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractEditListAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
        parent::__construct();
    }

    /**
     * Generic method for displaying a list of items.
     *
     * @param ServerRequestInterface $request                    Request object
     * @param ResponseInterface      $response                   Response object
     * @param string                 $serviceName                Service name to load list from
     * @param string                 $assignTo                   View variable to assign list to
     * @param string                 $ajaxTemplate               Template to use in AJAX mode
     * @param string                 $permission                 Permission to check
     * @param ?callable              $nonAjaxExtraParamsCallback Callback to add extra params in non-AJAX mode
     */
    protected function getGenericList(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $serviceName,
        string $assignTo,
        string $ajaxTemplate,
        string $permission = 'Content_Editor',
        ?callable $nonAjaxExtraParamsCallback = null
    ): ResponseInterface {
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, $permission);
        if ($newResponse) {
            return $newResponse;
        }
        $service = $this->dbServiceManager->get($serviceName);
        $params = [$assignTo => $service->getList()];
        $template = null;
        if ($nonAjax = !$this->isAjaxRequest($request)) {
            if ($nonAjaxExtraParamsCallback) {
                $params = array_merge($params, $nonAjaxExtraParamsCallback($params));
            }
        } else {
            $template = $ajaxTemplate;
        }

        // If this is an AJAX request, render the core list only, not the framing layout and buttons.
        return $this->renderTemplate($request, $response, $params, $template, $nonAjax);
    }
}
