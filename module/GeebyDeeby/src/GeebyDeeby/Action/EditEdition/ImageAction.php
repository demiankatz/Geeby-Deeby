<?php

/**
 * Edit edition image link action.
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

namespace GeebyDeeby\Action\EditEdition;

use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\EditionsImageService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;
use function strlen;

/**
 * Edit edition image link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ImageAction extends AbstractEditLinkAction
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
        // Special case: new image:
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $note = $this->getPostParam('note_id');
            $image = trim($this->getPostParam('image', ''));
            $iiif = trim($this->getPostParam('iiif', ''));
            $thumb = trim($this->getPostParam('thumb', ''));
            if (empty($image) && empty($iiif)) {
                return $this->jsonDie($response, 'Image path or IIIF URI must be set.');
            }
            // Build thumb path if none was provided:
            if (empty($thumb) && empty($iiif) && strlen($image)) {
                $parts = explode('.', $image);
                $nextToLast = count($parts) - 2;
                $parts[$nextToLast] .= 'thumb';
                $thumb = implode('.', $parts);
            }
            $service = $this->dbServiceManager->get(EditionsImageService::class);
            $entity = $service->createEntity()
                ->setEdition((int)$this->getRouteParam('id'))
                ->setNote($note ? (int)$note : null)
                ->setImagePath(empty($image) ? null : $image)
                ->setIiifUri(empty($iiif) ? null : $iiif)
                ->setThumbPath(empty($thumb) ? null : $thumb)
                ->setPosition((int)$this->getPostParam('pos'));
            try {
                $service->persistEntity($entity);
            } catch (\Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }
        return $this->handleGenericLink(
            $request,
            $response,
            EditionsImageService::class,
            null,
            null,
            'images',
            'getImagesForEdition',
            'geeby-deeby/editedition/image-list.phtml',
            retrieveLinkMethod: 'getByPrimaryKey',
            invertRetrieveLinkParams: true
        );
    }
}
