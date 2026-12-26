<?php

/**
 * Edit platform controller.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012.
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
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Controller;

use GeebyDeeby\Db\Service\PlatformService;

/**
 * Edit platform controller.
 *
 * @category GeebyDeeby
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditPlatformController extends AbstractBase
{
    /**
     * Display a list of platforms.
     *
     * @return mixed
     */
    public function listAction()
    {
        return $this->getGenericList(
            PlatformService::class,
            'platforms',
            'geeby-deeby/edit-platform/render-platforms'
        );
    }

    /**
     * Operate on a single platform.
     *
     * @return mixed
     */
    public function indexAction()
    {
        $assignMap = ['platform' => 'setPlatformName'];
        [$response] = $this->handleGenericItem(PlatformService::class, $assignMap, 'platform');
        return $response;
    }
}
