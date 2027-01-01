<?php

/**
 * Edit series arbitrary relationship link action.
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
use GeebyDeeby\Db\Service\SeriesRelationshipsValueService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit series arbitrary relationship link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RelationshipAction extends AbstractEditLinkAction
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
        // The relationship ID may have a leading 'i' indicating an inverse relationship; if we find this, we should
        // handle it here to keep the standard behavior consistent.
        $rid = $this->getRouteParam('relationship_id');
        if (substr($rid, 0, 1) === 'i') {
            $linkFrom = 'setObject';
            $linkTo = 'setSubject';
            $rid = substr($rid, 1);
            $invertRetrieve = true;
        } else {
            $linkFrom = 'setSubject';
            $linkTo = 'setObject';
            $invertRetrieve = false;
        }
        $extras = ['setRelationship' => $rid];
        return $this->handleGenericLink(
            $request,
            $response,
            SeriesRelationshipsValueService::class,
            $linkFrom,
            $linkTo,
            'relationshipsValues',
            'getRelationshipsForSeries',
            'geeby-deeby/editseries/relationship-list.phtml',
            $extras,
            retrieveLinkMethod: 'getBySubjectAndObjectAndRelationship',
            invertRetrieveLinkParams: $invertRetrieve
        );
    }
}
