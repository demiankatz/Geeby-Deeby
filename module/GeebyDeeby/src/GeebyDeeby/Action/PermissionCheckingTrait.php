<?php

/**
 * Default implementation of PermissionCheckingInterface.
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

use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A marker interface for permission-checking actions (used to trigger identity injection).
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
trait PermissionCheckingTrait
{
    /**
     * Current logged-in user (null for none, false for uninitialized).
     */
    protected UserEntityInterface|false|null $user = false;

    /**
     * Permission level required to access this action (null for none, false for uninitialized).
     */
    protected string|false|null $requiredPermission = false;

    /**
     * Set the current logged-in identity (or null if none).
     *
     * @param ?UserEntityInterface $identity User identity (or null)
     */
    public function setIdentity(?UserEntityInterface $identity): void
    {
        $this->user = $identity;
    }

    /**
     * Preprocess a request before the actual action is executed.
     *
     * This method is executed just before the actual action.
     * It is meant for preprocessing of requests in a shared base class of multiple actions.
     * It may return a suitable response or throw an exception if there are issues.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     */
    protected function preprocessRequest(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ?ResponseInterface {
        // Make sure the trait is correcty initialized so we don't miss a check by accident:
        if ($this->user === false) {
            throw new \Exception('PermissionCheckingTrait not initialized correctly; identity missing.');
        }
        if ($this->requiredPermission === false) {
            throw new \Exception('PermissionCheckingTrait not initialized correctly; required permission missing.');
        }
        if ($this->requiredPermission) {
            if (!method_exists($this, 'getHelper')) {
                throw new \Exception('PermissionCheckingTrait requires getHelper() method');
            }
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, $this->requiredPermission);
            if ($newResponse) {
                return $newResponse;
            }
        }
        return null;
    }
}
