<?php

/**
 * Creator AJAX search action.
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
use GeebyDeeby\Db\Service\PersonService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use GeebyDeeby\View\Helper\ShowPerson;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Creator AJAX search action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CreatorAjaxAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param ShowPerson    $nameHelper    ShowPerson view helper
     * @param PersonService $personService Person database service
     */
    public function __construct(
        #[Autowire(container: 'ViewHelperManager')]
        protected ShowPerson $nameHelper,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected PersonService $personService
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
        $ids = explode(',', $this->getPostParam('ids'));
        $index = [];
        foreach ($this->personService->getListForItemIds($ids) as $row) {
            $index[$row['Item_ID']] ??= [];
            $index[$row['Item_ID']][] = $row;
        }
        $formatPerson = function ($person): string {
            return htmlspecialchars(($this->nameHelper)($person));
        };
        $jsonData = [];
        foreach ($index as $id => $data) {
            $jsonData[$id] = implode('; ', array_map($formatPerson, $data));
        }
        return $this->getHelper(ResponseHelper::class)->getJsonResponse($response, ['msg' => $jsonData]);
    }
}
