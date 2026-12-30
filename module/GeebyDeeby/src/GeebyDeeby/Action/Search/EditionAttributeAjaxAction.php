<?php

/**
 * Edition attribute AJAX search action.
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

namespace GeebyDeeby\Action\Search;

use GeebyDeeby\Action\AbstractAction;
use GeebyDeeby\ActionHelper\ResponseHelper;
use GeebyDeeby\Db\Service\EditionsAttributesValueService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edition attribute AJAX search action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditionAttributeAjaxAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param EditionsAttributesValueService $attributeValueService Attribute value database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsAttributesValueService $attributeValueService
    ) {
        parent::__construct();
    }

    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $attributeId = $this->getPostParam('attribute_id');
        $ids = explode(',', $this->getPostParam('ids', ''));
        $result = [];
        $attributes = $this->attributeValueService->getAttributesForItem($ids, $attributeId);
        foreach ($attributes as $row) {
            // We only want to display one value per item, so it doesn't matter if we overwrite existing data here:
            $result[$row['Item_ID']] = '<b>' . htmlspecialchars($row['Editions_Attribute_Name']) . '</b>: '
                . htmlspecialchars($row['Editions_Attribute_Value']);
        }
        return $this->getHelper(ResponseHelper::class)->getJsonResponse($response, ['msg' => $result]);
    }
}
