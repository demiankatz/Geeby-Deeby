<?php

/**
 * Edit link entity action.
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

namespace GeebyDeeby\Action\EditLink;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Service\ItemsLinkService;
use GeebyDeeby\Db\Service\LinkService;
use GeebyDeeby\Db\Service\LinkTypeService;
use GeebyDeeby\Db\Service\PeopleLinkService;
use GeebyDeeby\Db\Service\SeriesLinkService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit link entity action.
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
            LinkService::class,
            [
                'link_name' => 'setLinkName',
                'url' => 'setUrl',
                'desc' => 'setDescription',
                'date_checked' => 'setDateChecked',
                'type_id' => 'setLinkType',
            ],
            'link',
            nonAjaxShowTemplate: 'geeby-deeby/editlink/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $params): array {
                $linkId = $params['affectedEntity']->getId();
                return [
                    'itemsLinks' => $this->dbServiceManager->get(ItemsLinkService::class)->getItemsForLink($linkId),
                    'peopleLinks' => $this->dbServiceManager->get(PeopleLinkService::class)->getPeopleForLink($linkId),
                    'seriesLinks' => $this->dbServiceManager->get(SeriesLinkService::class)->getSeriesForLink($linkId),
                ];
            },
            showExtraParamsCallback: function (): array {
                return ['linkTypes' => $this->dbServiceManager->get(LinkTypeService::class)->getList()];
            }
        );
    }
}
