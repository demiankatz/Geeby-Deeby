<?php

/**
 * User edit action.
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

use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Authentication\Adapter;
use GeebyDeeby\Crypt\PasswordHasher;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * User edit action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditAction extends AbstractUserEntityAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service manager
     * @param ?UserEntityInterface $user             Current logged-in user (or null if none)
     */
    public function __construct(
        PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
        parent::__construct($dbServiceManager);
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
        if (!($params = $this->getUserTemplateParams())) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'user/notfound');
        }
        // Make sure user is logged in.
        if (!$this->user || $params['user']['User_ID'] !== $this->user->getId()) {
            return $this->getHelper(RedirectHelper::class)->forceLogin($request, $response);
        }
        if (null !== $this->getPostParam('submit')) {
            $params['fullname'] = $this->getPostParam('Fullname');
            $params['address'] = $this->getPostParam('Address');
            $password = $this->getPostParam('Password');
            $password1 = $this->getPostParam('Password1');
            $password2 = $this->getPostParam('Password2');
            if ($params['fullname'] == '') {
                $params['error'] = 'Please fill out all required fields.';
            } elseif (
                $password1 !== $password2
                || str_contains($params['address'], '://')   // block spam addresses
            ) {
                $params['error'] = 'Your passwords did not match. Please try again.';
            } else {
                $userService = $this->dbServiceManager->get(UserService::class);
                try {
                    $authAdapter = new Adapter($userService, $params['user']['Username'], $password);
                    $passwordCheck = $authAdapter->authenticate();
                } catch (\Exception $e) {
                    $passwordCheck = null;
                }
                if (!empty($password1) && !($passwordCheck?->isValid())) {
                    $params['error'] = 'The existing password you provided is incorrect.';
                } else {
                    $user = $userService->getByPrimaryKey($params['user']['User_ID']);
                    $user->setName($params['fullname'])
                        ->setAddress($params['address']);
                    if (!empty($password1)) {
                        $hasher = new PasswordHasher();
                        $user->setPasswordHash($hasher->create($password1));
                    }
                    $userService->persistEntity($user);
                    return $this->getHelper(RedirectHelper::class)->redirectToRoute(
                        $response,
                        'user',
                        ['id' => $params['user']['User_ID']]
                    );
                }
            }
        } else {
            $params['fullname'] = $params['user']['Name'];
            $params['address'] = $params['user']['Address'];
        }

        return $this->renderTemplate($request, $response, $params);
    }
}
