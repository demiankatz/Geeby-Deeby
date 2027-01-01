<?php

/**
 * Edit item credit order action.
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

namespace GeebyDeeby\Action\EditItem;

use GeebyDeeby\Action\AbstractAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit item credit order action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CreditOrderAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param EditionService        $editionService Edition database service
     * @param EditionsCreditService $creditService  Edition credit database service
     * @param ?UserEntityInterface  $user           Current logged-in user (null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionService $editionService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsCreditService $creditService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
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
        if (!$request->getMethod() === 'POST') {
            return $this->jsonDie($response, 'Unexpected method');
        }
        // Only content editors are allowed to do this....
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($newResponse) {
            return $newResponse;
        }
        $editions = $this->editionService->getEditionsForItem($this->getRouteParam('id'));
        foreach ($editions as $current) {
            $credit = $this->creditService->getByEditionAndPersonAndRole(
                $current['Edition_ID'],
                $this->getPostParam('person_id'),
                $this->getPostParam('role_id')
            );
            if ($credit) {
                $credit->setPosition((int)$this->getPostParam('pos'));
                $this->creditService->persistEntity($credit);
            }
        }
        return $this->jsonReportSuccess($response);
    }
}
