<?php

/**
 * List items by year action.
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

namespace GeebyDeeby\Action\Item;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\EditionsReleaseDateService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * List items by year action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ByYearAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param EditionsReleaseDateService $editionsReleaseDateService Editions release date database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionsReleaseDateService $editionsReleaseDateService
    ) {
        parent::__construct();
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
        $raw = $this->editionsReleaseDateService->getItemsByYear();

        // Sort out information about editions:
        $editionsByItem = [];
        $sortedData = [];
        foreach ($raw as $current) {
            if (!isset($editionsByItem[$current['Item_ID']])) {
                $editionsByItem[$current['Item_ID']] = [];
            }
            $editionsByItem[$current['Item_ID']][$current['Edition_ID']] = 1;
            $dateKey = $current['Year'] . '|' . $current['Month'] . '|' . $current['Day'] . '|' . $current['Item_ID'];
            if (!isset($sortedData[$dateKey])) {
                $sortedData[$dateKey] = [];
            }
            $sortedData[$dateKey][] = $current;
        }

        $callback = function ($i) {
            return count(array_keys($i));
        };
        $editionsByItem = array_map($callback, $editionsByItem);

        // Use the information collected above to decide what edition information
        // to display to the user:
        $items = [];
        foreach ($sortedData as $currentSet) {
            $editions = [];
            foreach ($currentSet as $current) {
                $editions[] = $current['Edition_ID'];
            }
            $editions = array_unique($editions);
            $prependEdition
                = (count($editions) != $editionsByItem[$current['Item_ID']]);
            $last = false;
            foreach ($currentSet as $current) {
                if ($prependEdition) {
                    $current['Note'] = empty($current['Note'])
                        ? $current['Edition_Name']
                        : $current['Edition_Name'] . ' - ' . $current['Note'];
                } else {
                    if ($last) {
                        if ($last['Note'] == $current['Note']) {
                            continue;
                        }
                    }
                }
                $items[] = $last = $current;
            }
        }

        return $this->renderTemplate($request, $response, compact('items'));
    }
}
