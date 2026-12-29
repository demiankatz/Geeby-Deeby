<?php

/**
 * Edit edition date action.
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

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsReleaseDateService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition date action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class DateAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param EditionsReleaseDateService $releaseDateService Release date database service
     * @param ?UserEntityInterface       $user               Current logged-in user (or null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsReleaseDateService $releaseDateService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
    }

    /**
     * Add a date.
     *
     * @param ResponseInterface $response Response object
     */
    protected function addDate(ResponseInterface $response): ResponseInterface
    {
        $note = $this->getPostParam('note_id');
        $entity = $this->releaseDateService->createEntity()
            ->setEdition((int)$this->getRouteParam('id'))
            ->setYear((int)$this->getPostParam('year'))
            ->setMonth((int)$this->getPostParam('month'))
            ->setDay((int)$this->getPostParam('day'))
            ->setNote(empty($note) ? null : (int)$note);
        try {
            $this->releaseDateService->persistEntity($entity);
        } catch (\Exception $e) {
            return $this->jsonDie($response, $e->getMessage());
        }
        return $this->jsonReportSuccess($response);
    }

    /**
     * Remove a date.
     *
     * @param ResponseInterface $response Response object
     */
    protected function deleteDate(ResponseInterface $response): ResponseInterface
    {
        [$year, $month, $day] = explode(',', $this->getRouteParam('extra'));
        $entity = $this->releaseDateService
            ->getByEditionAndYearAndMonthAndDay($this->getRouteParam('id'), $year, $month, $day);
        try {
            $this->releaseDateService->deleteEntity($entity);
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
        // If this is a POST, we're adding a date....
        if ($request->getMethod() === 'POST') {
            return $this->addDate($response);
        }
        // If this is a DELETE, we're removing a date....
        if ($request->getMethod() === 'DELETE') {
            return $this->deleteDate($response);
        }
        // Default action: list dates:
        $primary = $this->getRouteParam('id');
        $params = [
            'releaseDates' => $this->releaseDateService->getDatesForEdition($primary),
        ];
        return $this->renderTemplate($request, $response, $params, 'geeby-deeby/editedition/date-list.phtml', false);
    }
}
