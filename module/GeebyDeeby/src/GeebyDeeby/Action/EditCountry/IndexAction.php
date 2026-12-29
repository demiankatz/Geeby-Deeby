<?php

/**
 * Edit country entity action.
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
 * MERCHANTABILountry or FITNESS FOR A PARTICULAR PURPOSE.  See the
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

namespace GeebyDeeby\Action\EditCountry;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Service\CountriesUriService;
use GeebyDeeby\Db\Service\CountryService;
use GeebyDeeby\Db\Service\PredicateService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit country entity action.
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
            CountryService::class,
            ['country' => 'setCountryName'],
            'country',
            nonAjaxShowTemplate: 'geeby-deeby/editcountry/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $params): array {
                return [
                    'uris' => $this->dbServiceManager->get(CountriesUriService::class)
                        ->getURIsForCountry($params['affectedEntity']),
                    'predicates' => $this->dbServiceManager->get(PredicateService::class)->getList(),
                ];
            }
        );
    }
}
