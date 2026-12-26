<?php

/**
 * Edit link controller.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012.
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
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Controller;

use GeebyDeeby\Db\Service\ItemsLinkService;
use GeebyDeeby\Db\Service\LinkService;
use GeebyDeeby\Db\Service\LinkTypeService;
use GeebyDeeby\Db\Service\PeopleLinkService;
use GeebyDeeby\Db\Service\SeriesLinkService;

/**
 * Edit link controller.
 *
 * @category GeebyDeeby
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditLinkController extends AbstractBase
{
    /**
     * Display a list of links.
     *
     * @return mixed
     */
    public function listAction()
    {
        $view = $this->getGenericList(
            LinkService::class,
            'links',
            'geeby-deeby/edit-link/render-links'
        );
        // If this is not an AJAX request, we also want to display types:
        if (!$this->getRequest()->isXmlHttpRequest()) {
            $view->linkTypes = $this->typelistAction()->linkTypes;
        }
        return $view;
    }

    /**
     * Operate on a single link.
     *
     * @return mixed
     */
    public function indexAction()
    {
        $assignMap = [
            'link_name' => 'setLinkName',
            'url' => 'setUrl',
            'desc' => 'setDescription',
            'date_checked' => 'setDateChecked',
            'type_id' => 'setLinkType',
        ];
        [$view, $ok] = $this->handleGenericItem(LinkService::class, $assignMap, 'link');
        if (!$ok) {
            return $view;
        }
        $view->linkTypes = $this->typelistAction()->linkTypes;
        // Add extra fields/controls if outside of a lightbox:
        if (!$this->getRequest()->isXmlHttpRequest()) {
            $linkId = $view->affectedEntity->getId();
            $view->itemsLinks = $this->getDbService(ItemsLinkService::class)->getItemsForLink($linkId);
            $view->peopleLinks = $this->getDbService(PeopleLinkService::class)->getPeopleForLink($linkId);
            $view->seriesLinks = $this->getDbService(SeriesLinkService::class)->getSeriesForLink($linkId);
            $view->setTemplate('geeby-deeby/edit-link/edit-full');
        }
        return $view;
    }

    /**
     * Display a list of types.
     *
     * @return mixed
     */
    public function typelistAction()
    {
        return $this->getGenericList(
            LinkTypeService::class,
            'linkTypes',
            'geeby-deeby/edit-link/render-types'
        );
    }

    /**
     * Operate on a single type.
     *
     * @return mixed
     */
    public function typeAction()
    {
        $assignMap = ['linkType' => 'setLinkTypeName'];
        [$response] = $this->handleGenericItem(LinkTypeService::class, $assignMap, 'linkType');
        return $response;
    }

    /**
     * Deal with link/item links.
     *
     * @return mixed
     */
    public function itemAction()
    {
        return $this->handleGenericLink(
            ItemsLinkService::class,
            'setLink',
            'setItem',
            'itemsLinks',
            'getItemsForLink',
            'geeby-deeby/edit-link/item-list.phtml',
            retrieveLinkMethod: 'getForLinkAndItem'
        );
    }

    /**
     * Deal with link/item links.
     *
     * @return mixed
     */
    public function personAction()
    {
        return $this->handleGenericLink(
            PeopleLinkService::class,
            'setLink',
            'setPerson',
            'peopleLinks',
            'getPeopleForLink',
            'geeby-deeby/edit-link/person-list.phtml',
            retrieveLinkMethod: 'getForLinkAndPerson'
        );
    }

    /**
     * Deal with link/series links.
     *
     * @return mixed
     */
    public function seriesAction()
    {
        return $this->handleGenericLink(
            SeriesLinkService::class,
            'setLink',
            'setSeries',
            'seriesLinks',
            'getSeriesForLink',
            'geeby-deeby/edit-link/series-list.phtml',
            retrieveLinkMethod: 'getForLinkAndSeries'
        );
    }
}
