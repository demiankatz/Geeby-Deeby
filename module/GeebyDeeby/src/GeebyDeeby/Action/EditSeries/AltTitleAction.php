<?php

/**
 * Edit series alternate title link action.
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
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * Edit series alternate title link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class AltTitleAction extends AbstractEditLinkAction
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
        // Special case: new title:
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $service = $this->dbServiceManager->get(SeriesAltTitleService::class);
            $note = $this->getPostParam('note_id');
            $title = trim((string)$this->getPostParam('title'));
            if (empty($title)) {
                return $this->jsonDie($response, 'Title must not be empty.');
            }
            $entity = $service->createEntity()
                ->setSeries($this->getRouteParam('id'))
                ->setNote(empty($note) ? null : $note)
                ->setAltName($title);
            $service->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        }
        // Prevent deletion of alt titles that are linked up:
        if ($request->getMethod() === 'DELETE') {
            $extra = $this->getRouteParam('extra');
            $result = $this->dbServiceManager->get(EditionService::class)->getBySeriesAltTitleId($extra);
            if (count($result) > 0) {
                $ed = $result[0];
                $msg = 'You cannot delete this title; it is assigned to Edition ' . $ed->getId() . '.';
                return $this->jsonDie($response, $msg);
            }
        }
        // Otherwise, treat this as a generic link:
        return $this->handleGenericLink(
            $request,
            $response,
            SeriesAltTitleService::class,
            null,
            null,
            'series_alt_titles',
            'getAltTitles',
            'geeby-deeby/editseries/alt-title-list.phtml',
            retrieveLinkMethod: 'getBySeriesAndId'
        );
    }
}
