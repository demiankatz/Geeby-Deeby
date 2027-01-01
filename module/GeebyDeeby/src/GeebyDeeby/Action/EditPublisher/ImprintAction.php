<?php

/**
 * Edit publisher imprint link action.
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

namespace GeebyDeeby\Action\EditPublisher;

use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\PublishersImprintService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * Edit publisher imprint link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ImprintAction extends AbstractEditLinkAction
{
    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        // Special case: new imprint:
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $name = trim((string)$this->getPostParam('imprint'));
            if (empty($name)) {
                return $this->jsonDie($response, 'Name must not be empty.');
            }
            $service = $this->dbServiceManager->get(PublishersImprintService::class);
            $entity = $service->createEntity()
                ->setPublisher($this->getRouteParam('id'))
                ->setImprintName($name);
            $service->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        }
        // Prevent deletion of imprints that are linked up:
        if ($request->getMethod() === 'DELETE') {
            $extra = $this->getRouteParam('extra');
            $result = $this->dbServiceManager->get(SeriesPublisherService::class)->getSeriesForImprint($extra);
            if (count($result) > 0) {
                $msg = 'You cannot delete this imprint; it is used by Series ' . $result[0]['Series_ID'] . '.';
                return $this->jsonDie($response, $msg);
            }
        }
        // Otherwise, treat this as a generic link:
        return $this->handleGenericLink(
            $request,
            $response,
            PublishersImprintService::class,
            null,
            null,
            'imprints',
            'getImprintsForPublisher',
            'geeby-deeby/editpublisher/imprint-list.phtml',
            retrieveLinkMethod: 'getLinkByPublisherAndImprint'
        );
    }
}
