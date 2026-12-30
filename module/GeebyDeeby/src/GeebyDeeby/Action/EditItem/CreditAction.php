<?php

/**
 * Edit item credit action.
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

use Exception;
use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit item credit action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CreditAction extends AbstractTemplateRenderingAction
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
     * Add a credit.
     *
     * @param ResponseInterface $response Response
     */
    protected function addCredit(ResponseInterface $response): ResponseInterface
    {
        $item = $this->getRouteParam('id');
        $note = $this->getPostParam('note_id');
        $editions = $this->editionService->getEditionsForItem($item);
        foreach ($editions as $current) {
            $editionId = $current['Edition_ID'];
            $credit = $this->creditService->createEntity()
                ->setEdition($editionId)
                ->setPerson((int)$this->getPostParam('person_id'))
                ->setRole((int)$this->getPostParam('role_id'))
                ->setPosition((int)$this->getPostParam('pos'))
                ->setNote($note ? (int)$note : null);
            $this->creditService->persistEntity($credit);
        }
        return $this->jsonReportSuccess($response);
    }

    /**
     * Remove a credit.
     *
     * @param ResponseInterface $response Response
     */
    protected function deleteCredit(ResponseInterface $response): ResponseInterface
    {
        [$person, $role] = explode(',', $this->getRouteParam('extra'));
        $editions = $this->editionService->getEditionsForItem($this->getRouteParam('id'));
        foreach ($editions as $current) {
            if ($credit = $this->creditService->getByEditionAndPersonAndRole($current['Edition_ID'], $person, $role)) {
                $this->creditService->deleteEntity($credit);
            }
        }
        return $this->jsonReportSuccess($response);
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
        // Only content editors are allowed to do this....
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($newResponse) {
            return $newResponse;
        }
        if ($request->getMethod() === 'POST') {
            try {
                return $this->addCredit($response);
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
        }
        if ($request->getMethod() === 'DELETE') {
            try {
                return $this->deleteCredit($response);
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
        }
        // Default action: display list:
        $primary = $this->getRouteParam('id');
        return $this->renderTemplate(
            $request,
            $response,
            ['credits' => $this->creditService->getCreditsForItem($primary, true)],
            'geeby-deeby/edititem/credits.phtml',
            false
        );
    }
}
