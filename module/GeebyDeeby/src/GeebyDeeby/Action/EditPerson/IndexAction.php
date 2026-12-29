<?php

/**
 * Edit person entity action.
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

namespace GeebyDeeby\Action\EditPerson;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Service\AuthorityService;
use GeebyDeeby\Db\Service\PeopleUriService;
use GeebyDeeby\Db\Service\PersonService;
use GeebyDeeby\Db\Service\PredicateService;
use GeebyDeeby\Db\Service\PseudonymService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit person entity action.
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
            PersonService::class,
            [
                'first' => 'setFirstName',
                'last' => 'setLastName',
                'extra' => 'setExtraDetails',
                'bio' => 'setBiography',
                'authority' => 'setAuthority',
            ],
            'person',
            nonAjaxShowTemplate: 'geeby-deeby/editperson/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $params): array {
                $personId = $params['affectedEntity']->getId();
                $pseudoService = $this->dbServiceManager->get(PseudonymService::class);
                return [
                    'pseudonyms' => $pseudoService->getPseudonyms($personId),
                    'realnames' => $pseudoService->getRealNames($personId),
                    'uris' => $this->dbServiceManager->get(PeopleUriService::class)
                        ->getURIsForPerson($params['affectedEntity']),
                    'predicates' => $this->dbServiceManager->get(PredicateService::class)->getList(),
                ];
            },
            showExtraParamsCallback: function (): array {
                return [
                    'authorities' => $this->dbServiceManager->get(AuthorityService::class)->getList(),
                ];
            }
        );
    }
}
