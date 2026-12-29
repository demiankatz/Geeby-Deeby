<?php

/**
 * Edit edition OCLC number link action.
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

use Exception;
use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\EditionsOclcNumberService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition OCLC number link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class OclcNumberAction extends AbstractEditLinkAction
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
        // Special case: new OCLC number:
        if ($request->getMethod() === 'POST') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            $service = $this->dbServiceManager->get(EditionsOclcNumberService::class);
            $note = $this->getPostParam('note_id');
            $entity = $service->createEntity()
                ->setEdition($this->getRouteParam('id'))
                ->setNote(empty($note) ? null : (int)$note)
                ->setOclcNumber(trim($this->getPostParam('oclc_number')));
            if (!$entity->getOclcNumber()) {
                return $this->jsonDie($response, 'OCLC number must not be empty.');
            }
            try {
                $service->persistEntity($entity);
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }
        return $this->handleGenericLink(
            $request,
            $response,
            EditionsOclcNumberService::class,
            null,
            null,
            'oclcNumbers',
            'getOCLCNumbersForEdition',
            'geeby-deeby/editedition/oclc-number-list.phtml',
            retrieveLinkMethod: 'getByPrimaryKey',
            invertRetrieveLinkParams: true
        );
    }
}
