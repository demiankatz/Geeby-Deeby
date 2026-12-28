<?php

/**
 * Log in action.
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

namespace GeebyDeeby\Action\Index;

use DateTime;
use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use GeebyDeeby\Session\Helper\FollowupHelper;
use Laminas\Authentication\AuthenticationService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Log in action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class LoginAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param AuthenticationService $authenticationService Authentication service
     * @param FollowupHelper        $followupHelper        Followup helper
     * @param UserService           $userService           User database service
     */
    public function __construct(
        protected AuthenticationService $authenticationService,
        protected FollowupHelper $followupHelper,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected UserService $userService
    ) {
        parent::__construct();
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
        $params = [];
        if ($request->getParsedBody()) {
            try {
                $result = $this->authenticationService->authenticate(
                    new \GeebyDeeby\Authentication\Adapter(
                        $this->userService,
                        $this->getPostParam('user'),
                        $this->getPostParam('pass')
                    )
                );
            } catch (\GeebyDeeby\Authentication\UnapprovedUserException $e) {
                $params['msg'] = 'Your account has not been approved yet.';
                return $this->renderTemplate($request, $response, $params);
            }
            if ($result->isValid()) {
                $user = $this->userService->getByPrimaryKey($result->getIdentity())->setLastLoginDate(new DateTime());
                $this->userService->persistEntity($user);
                $redirectHelper = $this->getHelper(RedirectHelper::class);
                if ($url = $this->followupHelper->retrieveAndClear('url')) {
                    return $redirectHelper->redirectToUrl($response, $url);
                }
                return $redirectHelper->redirectToRoute($response, 'home');
            }
            $params['msg'] = 'Invalid credentials; please try again.';
        } else {
            $followup = $this->followupHelper->retrieve();

            // Never redirect back to the login screen after login!
            if ($followup->url == $this->getServerUrlHelper()->getCurrentUrl()) {
                unset($followup->url);
            }

            // Set followup to referer if not already set:
            $referer = $request->getHeaderLine('Referer');
            if (!empty($referer) && !isset($followup->url)) {
                $this->followupHelper->store([], $referer);
            }
        }
        return $this->renderTemplate($request, $response, $params);
    }
}
