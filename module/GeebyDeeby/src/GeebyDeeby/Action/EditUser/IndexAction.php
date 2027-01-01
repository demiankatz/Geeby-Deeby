<?php

/**
 * Edit user entity action.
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
 * MERCHANTABILountry or FITNESS FOR A PARTICULAR PURPOSE.  See the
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

namespace GeebyDeeby\Action\EditUser;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Crypt\PasswordHasher;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\PersonService;
use GeebyDeeby\Db\Service\UserGroupService;
use GeebyDeeby\Db\Service\UserService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit user entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractEditEntityAction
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
        // Validate password:
        $password = $this->getPostParam('password');
        if ($this->getPostParam('password_confirm') !== $password) {
            return $this->jsonDie($response, 'Passwords must match!');
        }

        return $this->handleGenericItem(
            $request,
            $response,
            UserService::class,
            [
                'username' => 'setUsername',
                'name' => 'setName',
                'address' => 'setAddress',
                'approved' => 'setIsApproved',
                'person_id' => 'setPerson',
                'group_id' => 'setUserGroup',
            ],
            'user',
            'User_Editor',
            nonAjaxShowTemplate: 'geeby-deeby/edituser/edit-full',
            showExtraParamsCallback: function (array $params): array {
                $extraParams = [];
                // Add associated person details, if necessary:
                if (($personId = $params['user']['Person_ID'] ?? -1) > 0) {
                    if ($person = $this->dbServiceManager->get(PersonService::class)->getByPrimaryKey($personId)) {
                        $extraParams['person'] = $person->toArray();
                    }
                }

                // Load group list:
                $extraParams['usergroups'] = $this->dbServiceManager->get(UserGroupService::class)->getList();
                return $extraParams;
            },
            extraSaveProcessingCallback: function (UserEntityInterface $entity) use ($password): void {
                $hasher = new PasswordHasher();
                $entity->setPasswordHash($hasher->create($password));
            }
        );
    }
}
