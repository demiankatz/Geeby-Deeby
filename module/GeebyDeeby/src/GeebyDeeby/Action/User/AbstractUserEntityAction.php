<?php

/**
 * Abstract user entity action.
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

namespace GeebyDeeby\Action\User;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\ServiceManager\Factory\Autowire;

/**
 * Abstract user entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractUserEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager $dbServiceManager Database service manager
     */
    #[Autowire]
    public function __construct(
        protected PluginManager $dbServiceManager
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a user (or return null if not found).
     */
    protected function getUserTemplateParams(): ?array
    {
        $id = $this->getRouteParam('id');
        $service = $this->dbServiceManager->get(UserService::class);
        $entity = (null === $id) ? null : $service->getByPrimaryKey((int)$id);
        if (!$entity) {
            return null;
        }
        return ['user' => $entity->toArray()];
    }
}
