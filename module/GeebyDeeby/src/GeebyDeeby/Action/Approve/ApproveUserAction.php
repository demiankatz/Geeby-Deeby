<?php

/**
 * Approve user action.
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

namespace GeebyDeeby\Action\Approve;

use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\UserService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Approve user action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ApproveUserAction extends AbstractApproveAction
{
    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $redirect = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Approver');
        if ($redirect) {
            return $redirect;
        }
        $id = $this->getPostParam('id');
        if (null === $id) {
            return $this->jsonDie($response, 'Missing ID value.');
        }
        $service = $this->dbServiceManager->get(UserService::class);
        $user = $service->getByPrimaryKey($id);
        if (!$user) {
            return $this->jsonDie($response, 'Problem loading user data.');
        }
        if ($user->isApproved()) {
            return $this->jsonDie($response, 'User already approved.');
        }
        $person_id = (int)$this->getPostParam('person_id');
        $user->setPerson($person_id ? $person_id : null)
            ->setUsername($this->getPostParam('username'))
            ->setName($this->getPostParam('fullname'))
            ->setAddress($this->getPostParam('address'))
            ->setIsApproved(true);
        $service->persistEntity($user);
        try {
            $this->sendApprovalEmail($request, $user->getAddress());
        } catch (\Exception $e) {
            return $this->jsonDie(
                $response,
                'Problem sending email; user approved anyway. Details: ' . $e->getMessage()
            );
        }
        return $this->jsonReportSuccess($response);
    }
}
