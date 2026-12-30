<?php

/**
 * Edit item creator action.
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
use GeebyDeeby\Db\Service\CitationService;
use GeebyDeeby\Db\Service\ItemsCreatorsCitationService;
use GeebyDeeby\Db\Service\ItemsCreatorService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function in_array;

/**
 * Edit item creator action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CreatorAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (null if none)
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
        parent::__construct();
    }

    /**
     * Support method for creatorAction().
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function modifyCreator(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $rowId = $this->getRouteParam('extra');
        return $this->renderTemplate(
            $request,
            $response,
            [
                'row' => $this->dbServiceManager->get(ItemsCreatorService::class)->getByPrimaryKey($rowId),
                'citations' => $this->dbServiceManager->get(CitationService::class)->getList(),
                'selectedCitations' => $this->dbServiceManager->get(ItemsCreatorsCitationService::class)
                    ->getCitations($rowId),
            ],
            'geeby-deeby/edititem/modify-creator',
            // If this is an AJAX request, render the core list only, not the framing layout and buttons.
            !$this->isAjaxRequest($request)
        );
    }

    /**
     * Add a creator.
     *
     * @param ResponseInterface $response Response
     */
    protected function addCreator(ResponseInterface $response): ResponseInterface
    {
        $service = $this->dbServiceManager->get(ItemsCreatorService::class);
        $entity = $service->createEntity()
            ->setItem($this->getRouteParam('id'))
            ->setPerson($this->getPostParam('person_id'))
            ->setRole($this->getPostParam('role_id'));
        $service->persistEntity($entity);
        return $this->jsonReportSuccess($response);
    }

    /**
     * Remove a creator.
     *
     * @param ResponseInterface $response Response
     */
    protected function deleteCreator(ResponseInterface $response): ResponseInterface
    {
        $service = $this->dbServiceManager->get(ItemsCreatorService::class);
        [$person, $role] = explode(',', $this->getRouteParam('extra'));
        try {
            $entity = $service->getByItemAndPersonAndRole($this->getRouteParam('id'), $person, $role);
            $service->deleteEntity($entity);
        } catch (\Exception $e) {
            return $this->jsonDie($response, $e->getMessage());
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
        try {
            // Modify the publisher if it's a GET/POST and has an extra set.
            if (
                in_array($request->getMethod(), ['GET', 'POST'])
                && null !== $this->getRouteParam('extra')
                && 'NEW' !== $this->getRouteParam('extra')
            ) {
                return $this->modifyCreator($request, $response);
            }
            if ($request->getMethod() === 'POST') {
                return $this->addCreator($response);
            }
            if ($request->getMethod() === 'DELETE') {
                return $this->deleteCreator($response);
            }
        } catch (Exception $e) {
            return $this->jsonDie($response, $e->getMessage());
        }
        // Default action: display list:
        $primary = $this->getRouteParam('id');
        return $this->renderTemplate(
            $request,
            $response,
            ['creators' => $this->dbServiceManager->get(ItemsCreatorService::class)->getCreatorsForItem($primary)],
            'geeby-deeby/edititem/creators.phtml',
            false
        );
    }
}
