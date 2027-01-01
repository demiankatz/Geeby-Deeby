<?php

/**
 * Edit publisher address link action.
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
use GeebyDeeby\Db\Service\PublishersAddressService;
use GeebyDeeby\Db\Service\SeriesPublisherService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit publisher address link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class AddressAction extends AbstractEditLinkAction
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
        // Special case: new address:
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $countryId = $this->getPostParam('country');
            if (!$countryId) {
                return $this->jsonDie($response, 'Country must be specified.');
            }
            $cityId = $this->getPostParam('city');
            $addressService = $this->dbServiceManager->get(PublishersAddressService::class);
            $entity = $addressService->createEntity()
                ->setPublisher($this->getRouteParam('id'))
                ->setCountry((int)$countryId)
                ->setCity($cityId ? (int)$cityId : null)
                ->setStreet($this->getPostParam('street'));
            $addressService->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        }
        // Prevent deletion of addresses that are linked up:
        if ($request->getMethod() === 'DELETE') {
            $extra = $this->getRouteParam('extra');
            $result = $this->dbServiceManager->get(SeriesPublisherService::class)->getSeriesForAddress($extra);
            if (isset($result[0])) {
                $msg = 'You cannot delete this address; it is used by Series ' . $result[0]->getId() . '.';
                return $this->jsonDie($response, $msg);
            }
        }
        // Otherwise, treat this as a generic link:
        return $this->handleGenericLink(
            $request,
            $response,
            PublishersAddressService::class,
            null,
            null,
            'addresses',
            'getAddressesForPublisher',
            'geeby-deeby/editpublisher/address-list.phtml',
            retrieveLinkMethod: 'getAddressesForPublisherPublisherAddress'
        );
    }
}
