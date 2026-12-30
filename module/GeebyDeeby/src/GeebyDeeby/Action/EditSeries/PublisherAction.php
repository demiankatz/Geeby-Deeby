<?php

/**
 * Edit series publisher link action.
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

namespace GeebyDeeby\Action\EditSeries;

use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\PublishersAddressService;
use GeebyDeeby\Db\Service\PublishersImprintService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;
use function in_array;

/**
 * Edit series publisher link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class PublisherAction extends AbstractEditLinkAction
{
    /**
     * Handle publisher modification.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function modifyPublisher(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $rowId = $this->getRouteParam('extra');
        $service = $this->dbServiceManager->get(SeriesPublisherService::class);
        if ($request->getMethod() === 'POST') {
            $imprint = $this->getPostParam('imprint');
            $address = $this->getPostParam('address');
            $entity = $service->getByPrimaryKey($rowId);
            $entity->setImprint(empty($imprint) ? null : $imprint)
                ->setAddress(empty($address) ? null : $address);
            $service->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        }
        $row = $service->getByPrimaryKey($rowId)->toArray();
        $addresses = $this->dbServiceManager->get(PublishersAddressService::class)
            ->getAddressesForPublisher($row['Publisher_ID']);
        $imprints = $this->dbServiceManager->get(PublishersImprintService::class)
            ->getImprintsForPublisher($row['Publisher_ID']);

        return $this->renderTemplate(
            $request,
            $response,
            compact('row', 'addresses', 'imprints'),
            'geeby-deeby/editseries/modify-publisher',
            // If this is an AJAX request, render the core list only, not the framing layout and buttons.
            !$this->isAjaxRequest($request)
        );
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
        // Modify the publisher if it's a GET/POST and has an extra set.
        if (
            in_array($request->getMethod(), ['GET', 'POST'])
            && null !== $this->getRouteParam('extra')
            && 'NEW' !== $this->getRouteParam('extra')
        ) {
            return $this->modifyPublisher($request, $response);
        }

        // Special case: new publisher:
        if ($request->getMethod() === 'POST') {
            $service = $this->dbServiceManager->get(SeriesPublisherService::class);
            $note = $this->getPostParam('note_id');
            $entity = $service->createEntity()
                ->setSeries($this->getRouteParam('id'))
                ->setPublisher($this->getPostParam('publisher_id'))
                ->setNote($note ? $note : null);
            $service->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        }

        if ($request->getMethod() === 'DELETE') {
            $extra = $this->getRouteParam('extra');
            $result = $this->dbServiceManager->get(EditionService::class)->getByPreferredPublisherId($extra);
            if (count($result) > 0) {
                $ed = $result[0];
                $msg = 'You cannot delete this publisher; it is assigned to Edition ' . $ed->getId() . '.';
                return $this->jsonDie($response, $msg);
            }
        }
        // Otherwise, treat this as a generic link:
        return $this->handleGenericLink(
            $request,
            $response,
            SeriesPublisherService::class,
            null,
            null,
            'series_publishers',
            'getPublishersForSeries',
            'geeby-deeby/editseries/publisher-list.phtml',
            retrieveLinkMethod: 'getBySeriesAndId'
        );
    }
}
