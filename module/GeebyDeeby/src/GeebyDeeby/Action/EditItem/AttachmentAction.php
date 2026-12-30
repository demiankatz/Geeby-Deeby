<?php

/**
 * Edit item attached item link action.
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

namespace GeebyDeeby\Action\EditItem;

use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\ItemsInCollectionService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit item attached item link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class AttachmentAction extends AbstractEditLinkAction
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
        if ($this->user && $request->getMethod() === 'DELETE') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $collection = $this->getRouteParam('id');
            [$item, $pos] = explode(',', $this->getRouteParam('extra'));
            $service = $this->dbServiceManager->get(ItemsInCollectionService::class);
            if ($entity = $service->getByCollectionItemAndItemAndPosition($collection, $item, $pos)) {
                $service->deleteEntity($entity);
            }
            return $this->jsonReportSuccess($response);
        }
        $note = $this->getPostParam('note_id');
        $extras = ['setPosition' => 0, 'setNote' => empty($note) ? null : (int)$note];
        return $this->handleGenericLink(
            $request,
            $response,
            ItemsInCollectionService::class,
            'setCollectionItem',
            'setItem',
            'item_list',
            'getItemsForCollection',
            'geeby-deeby/edititem/list.phtml',
            $extras,
            retrieveLinkMethod: 'getByCollectionItemAndItemAndPosition'
        );
    }
}
