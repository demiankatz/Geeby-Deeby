<?php

/**
 * Edit edition credit action.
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

namespace GeebyDeeby\Action\EditEdition;

use Exception;
use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition credit action.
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
     * @param EditionsCreditService $creditService Credit database service
     * @param ?UserEntityInterface  $user          Current logged-in user (or null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsCreditService $creditService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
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
        // POST action:
        if ($request->getMethod() === 'POST') {
            $note = $this->getPostParam('note_id');
            $entity = $this->creditService->createEntity()
                ->setEdition((int)$this->getRouteParam('id'))
                ->setPerson((int)$this->getPostParam('person_id'))
                ->setRole((int)$this->getPostParam('role_id'))
                ->setPosition((int)$this->getPostParam('pos'))
                ->setNote($note ? (int)$note : null);
            try {
                $this->creditService->persistEntity($entity);
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }
        // DELETE action:
        if ($request->getMethod() === 'DELETE') {
            [$person, $role] = explode(',', $this->getRouteParam('extra'));
            $entity = $this->creditService->getByEditionAndPersonAndRole($this->getRouteParam('id'), $person, $role);
            if ($entity) {
                try {
                    $this->creditService->deleteEntity($entity);
                } catch (Exception $e) {
                    return $this->jsonDie($response, $e->getMessage());
                }
            }
            return $this->jsonReportSuccess($response);
        }
        // Default behavior: show list:
        $primary = $this->getRouteParam('id');
        $params = ['credits' => $this->creditService->getCreditsForEdition($primary)];
        return $this->renderTemplate($request, $response, $params, 'geeby-deeby/editedition/credits.phtml', false);
    }
}
