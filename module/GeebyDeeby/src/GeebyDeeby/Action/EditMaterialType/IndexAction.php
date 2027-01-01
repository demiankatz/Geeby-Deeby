<?php

/**
 * Edit material type entity action.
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

namespace GeebyDeeby\Action\EditMaterialType;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Entity\MaterialTypeEntityInterface;
use GeebyDeeby\Db\Service\MaterialTypeService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit material type entity action.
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
     * Support method for indexAction -- set a default material type.
     *
     * @param MaterialTypeEntityInterface $row Material type to set as default
     */
    protected function setDefaultMaterialType(MaterialTypeEntityInterface $row): void
    {
        // If row is already set as default, no further action is needed:
        if ($row->isDefault()) {
            return;
        }

        $this->dbServiceManager->get(MaterialTypeService::class)->setDefaultMaterialType($row);
    }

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
            MaterialTypeService::class,
            [
                'material' => 'setSingularName',
                'material_plural' => 'setPluralName',
                'material_rdf' => 'setRdfClass',
            ],
            'material',
            extraSaveProcessingCallback: function (MaterialTypeEntityInterface $entity): void {
                if ($this->getPostParam('default')) {
                    $this->setDefaultMaterialType($entity);
                }
            }
        );
    }
}
