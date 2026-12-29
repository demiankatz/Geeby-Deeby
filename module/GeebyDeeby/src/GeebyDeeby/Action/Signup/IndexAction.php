<?php

/**
 * Signup action.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012-2026.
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

namespace GeebyDeeby\Action\Signup;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Crypt\PasswordHasher;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Signup action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param UserService $userService User database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected UserService $userService
    ) {
    }

    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $defaultReason = 'I want to submit spam to the site.';
        $params = ['reason' => $this->getPostParam('Reason', $defaultReason)];
        $template = null;
        if (null !== $this->getPostParam('submit')) {
            $params['user'] = $this->getPostParam('Username');
            $params['fullname'] = $this->getPostParam('Fullname');
            $params['address'] = $this->getPostParam('Address');
            if (!empty($params['address'])) {
                $emailValidator = new \Laminas\Validator\EmailAddress();
                $validEmail = $emailValidator->isValid($params['address']);
            } else {
                $validEmail = true;
            }
            $password1 = $this->getPostParam('Password1');
            $password2 = $this->getPostParam('Password2');
            if ($params['user'] == '' || $params['fullname'] == '' || $password1 == '') {
                $params['error'] = 'Please fill out all required fields.';
            } elseif (!preg_match('/^[0-9a-zA-Z-_]+$/', $params['user'])) {
                $params['error'] = 'Username must consist of letters, numbers, dashes and underscores.';
            } elseif (
                $password1 != $password2
                || str_contains($params['address'], '://')   // block spam addresses
            ) {
                $params['error'] = 'Your passwords did not match. Please try again.';
            } elseif (!$validEmail) {
                $params['error'] = 'The email address you provided is invalid. Please try again.';
            } else {
                $exists = $this->userService->getByUsername($params['user']);
                if ($exists) {
                    $params['error'] = 'The username you selected is already in use.';
                } else {
                    $hasher = new PasswordHasher();
                    $newUser = $this->userService->createEntity()
                        ->setUsername($params['user'])
                        ->setPasswordHash($hasher->create($password1))
                        ->setName($params['fullname'])
                        ->setAddress($params['address'])
                        ->setJoinReason($params['reason'])
                        ->setPerson(null);
                    $this->userService->persistEntity($newUser);
                    $template = 'geeby-deeby/signup/success';
                }
            }
        }
        return $this->renderTemplate($request, $response, $params, $template);
    }
}
