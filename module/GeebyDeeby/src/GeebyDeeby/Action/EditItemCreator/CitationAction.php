<?php

/**
 * Edit item creator citation action.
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

namespace GeebyDeeby\Action\EditItemCreator;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\ItemsCreatorsCitationService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit item creator citation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CitationAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param ItemsCreatorsCitationService $citationService Citation database service
     * @param ?UserEntityInterface         $user            Current logged-in user (null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected ItemsCreatorsCitationService $citationService,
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
        // Only content editors are allowed to do this....
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($newResponse) {
            return $newResponse;
        }
        $creator = $this->getRouteParam('id');
        $citation = $this->getRouteParam('extra');
        try {
            if ($request->getMethod() === 'POST') {
                $this->citationService->persistEntity(
                    $this->citationService->createEntity()->setCitation((int)$citation)->setCreator((int)$creator)
                );
                return $this->jsonReportSuccess($response);
            } elseif ($request->getMethod() === 'DELETE') {
                $this->citationService->deleteEntity(
                    $this->citationService->getByCreatorAndCitation($creator, $citation)
                );
                return $this->jsonReportSuccess($response);
            }
        } catch (\Exception $e) {
            return $this->jsonDie($response, $e->getMessage());
        }
        // Default behavior: display list:
        $primary = $this->getRouteParam('id');
        return $this->renderTemplate(
            $request,
            $response,
            ['selectedCitations' => $this->citationService->getCitations($primary)],
            'geeby-deeby/edititemcreator/citation-list.phtml',
            false
        );
    }
}
