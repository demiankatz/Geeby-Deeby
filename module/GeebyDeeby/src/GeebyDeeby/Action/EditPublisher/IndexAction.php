<?php

/**
 * Edit publisher entity action.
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

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Service\CityService;
use GeebyDeeby\Db\Service\CountryService;
use GeebyDeeby\Db\Service\LinkTypeService;
use GeebyDeeby\Db\Service\PredicateService;
use GeebyDeeby\Db\Service\PublishersAddressService;
use GeebyDeeby\Db\Service\PublisherService;
use GeebyDeeby\Db\Service\PublishersImprintService;
use GeebyDeeby\Db\Service\PublishersUriService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit publisher entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractEditEntityAction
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
        return $this->handleGenericItem(
            $request,
            $response,
            PublisherService::class,
            ['publisher' => 'setPublisherName'],
            'publisher',
            nonAjaxShowTemplate: 'geeby-deeby/editpublisher/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $params): array {
                $publisherId = $params['affectedEntity']->getId();
                return [
                    'cities' => $this->dbServiceManager->get(CityService::class)->getList(),
                    'countries' => $this->dbServiceManager->get(CountryService::class)->getList(),
                    'addresses' => $this->dbServiceManager->get(PublishersAddressService::class)
                        ->getAddressesForPublisher($publisherId),
                    'imprints' => $this->dbServiceManager->get(PublishersImprintService::class)
                        ->getImprintsForPublisher($publisherId),
                    'predicates' => $this->dbServiceManager->get(PredicateService::class)->getList(),
                    'uris' => $this->dbServiceManager->get(PublishersUriService::class)
                        ->getURIsForPublisher($publisherId),
                ];
            },
            showExtraParamsCallback: function (): array {
                return ['linkTypes' => $this->dbServiceManager->get(LinkTypeService::class)->getList()];
            }
        );
    }
}
