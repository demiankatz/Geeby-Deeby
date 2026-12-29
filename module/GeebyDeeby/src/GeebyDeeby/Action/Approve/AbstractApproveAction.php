<?php

/**
 * Abstract approval action.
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

use DateTime;
use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\ItemsReviewService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\SeriesReviewService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\Db\Service\UserService;
use GeebyDeeby\EmailService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Abstract approval action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractApproveAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     * @param EmailService         $emailService     Email service
     * @param array                $config           Site configuration
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user,
        protected EmailService $emailService,
        #[Autowire(service: 'Config', path: 'geeby-deeby', default: [])]
        protected array $config
    ) {
    }

    /**
     * Approve a review or comment.
     *
     * @param ServerRequestInterface $request  Request object
     * @param ResponseInterface      $response Response object
     * @param string                 $type     Review type: 'item' or 'series'
     */
    public function approveReview(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $type
    ): ResponseInterface {
        $redirect = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Approver');
        if ($redirect) {
            return $redirect;
        }
        $userId = $this->getPostParam('user_id');
        $itemId = $this->getPostParam($type . '_id');
        $text = $this->getPostParam('text');
        if (null === $userId) {
            return $this->jsonDie($response, 'Missing User ID value.');
        }
        if (null === $itemId) {
            return $this->jsonDie($response, 'Missing ' . ucwords($type) . ' ID value.');
        }
        if (empty($text)) {
            return $this->jsonDie($response, 'Text must not be blank.');
        }

        $user = $this->dbServiceManager->get(UserService::class)->getByPrimaryKey($userId);
        if (!$user) {
            return $this->jsonDie($response, 'Problem loading user data.');
        }

        $serviceName = $type === 'item' ? ItemService::class : SeriesService::class;
        $itemOrSeries = $this->dbServiceManager->get($serviceName)->getByPrimaryKey($itemId);
        if (!$itemOrSeries) {
            return $this->jsonDie($response, 'Problem loading item data.');
        }

        $service = $this->dbServiceManager->get(
            $type === 'item' ? ItemsReviewService::class : SeriesReviewService::class
        );
        $lookupMethod = $type === 'item' ? 'getByUserAndItem' : 'getByUserAndSeries';
        $entity = $service->$lookupMethod($userId, $itemId);
        if ($entity->isApproved()) {
            return $this->jsonDie($response, 'Already approved!');
        }
        $entity->setReview($text)->setIsApproved(true)->setAddedDate(new DateTime());
        $service->persistEntity($entity);
        return $this->jsonReportSuccess($response);
    }

    /**
     * Reject a review or comment.
     *
     * @param ServerRequestInterface $request  Request object
     * @param ResponseInterface      $response Response object
     * @param string                 $type     Review type: 'item' or 'series'
     */
    public function rejectReview(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $type
    ): ResponseInterface {
        $redirect = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Approver');
        if ($redirect) {
            return $redirect;
        }
        $userId = $this->getPostParam('user_id');
        $itemId = $this->getPostParam($type . '_id');
        if (null === $userId) {
            return $this->jsonDie($response, 'Missing User ID value.');
        }
        if (null === $itemId) {
            return $this->jsonDie($response, 'Missing ' . ucwords($type) . ' ID value.');
        }

        $user = $this->dbServiceManager->get(UserService::class)->getByPrimaryKey($userId);
        if (!$user) {
            return $this->jsonDie($response, 'Problem loading user data.');
        }

        $serviceName = $type === 'item' ? ItemService::class : SeriesService::class;
        $itemOrSeries = $this->dbServiceManager->get($serviceName)->getByPrimaryKey($itemId);
        if (!$itemOrSeries) {
            return $this->jsonDie($response, 'Problem loading item data.');
        }

        $service = $this->dbServiceManager->get(
            $type === 'item' ? ItemsReviewService::class : SeriesReviewService::class
        );
        $lookupMethod = $type === 'item' ? 'getByUserAndItem' : 'getByUserAndSeries';
        $entity = $service->$lookupMethod($userId, $itemId);
        if ($entity->isApproved()) {
            return $this->jsonDie($response, 'Already approved!');
        }
        $service->deleteEntity($entity);
        return $this->jsonReportSuccess($response);
    }

    /**
     * Send an account approval email.  Report success or failure.
     *
     * @param ServerRequestInterface $request Request object
     * @param string                 $address Target email address
     *
     * @throws \Exception
     */
    protected function sendApprovalEmail(ServerRequestInterface $request, string $address): void
    {
        // If we don't have an address, we'll skip the email step:
        $address = trim($address);
        if (empty($address)) {
            return;
        }
        $subject = ($this->config['siteTitle'] ?? '') . ' Membership';
        $message = $this->templateRenderer
            ->renderTemplateAsString($request, 'emails/account-approval.phtml', useLayout: false);
        $from = $this->config['siteEmail'] ?? null;
        $this->emailService->send($address, $subject, $message, $from);
    }
}
