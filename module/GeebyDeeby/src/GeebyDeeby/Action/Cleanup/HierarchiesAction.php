<?php

/**
 * Cleanup hierarchies action.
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

namespace GeebyDeeby\Action\Cleanup;

use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\ItemsInCollectionService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_object;

/**
 * Cleanup hierarchies action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class HierarchiesAction extends AbstractCleanupAction
{
    /**
     * Constructor.
     *
     * @param ItemsInCollectionService $itemsInCollectionService Items in collection database service
     * @param EditionService           $editionService           Edition database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected ItemsInCollectionService $itemsInCollectionService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionService $editionService
    ) {
        parent::__construct();
    }

    /**
     * Support method for processHierarchy() -- process a single parent-child
     * pairing.
     *
     * @param array $parent Parent Edition information
     * @param array $child  Child Item information
     */
    protected function processHierarchyItem(array $parent, array $child): void
    {
        $seriesEditions = $this->editionService->getByItemAndSeries($child['Item_ID'], $parent['Series_ID']);

        // Search editions in the current series to see if we have one that
        // can be assigned the current edition as its parent.
        foreach ($seriesEditions as $edition) {
            $currentParent = $edition->getParentEdition();
            if ($currentParent?->getId() == $parent['Edition_ID']) {
                throw new \Exception('Duplicate encountered!');
            }
            if (!$currentParent) {
                $edition->setPreferredPublisher($parent['Preferred_Series_Publisher_ID'])
                    ->setParentEdition($parent['Edition_ID'])
                    ->setPositionInParent($child['Position'])
                    ->setExtentInParent($child['Note']);
                $this->editionService->persistEntity($edition);
                return;
            }
        }

        // Favor a series match over a general match for copying associated
        // data....
        if (isset($edition) && is_object($edition)) {
            $templateEdition = $edition;
        } else {
            $anyEditions = $this->editionService->getByItem($child['Item_ID']);
            $templateEdition = $anyEditions[0] ?? null;
        }

        // If we got this far, we need to create a new edition:
        $newEdition = $this->editionService->createEntity()
            ->setEditionName($parent['Edition_Name'])
            ->setSeries($parent['Series_ID'])
            ->setItem($child['Item_ID'])
            ->setPreferredPublisher($parent['Preferred_Series_Publisher_ID'])
            ->setParentEdition($parent['Edition_ID'])
            ->setPositionInParent($child['Position'])
            ->setExtentInParent($child['Note']);
        $this->editionService->persistEntity($newEdition);
        if ($templateEdition) {
            $this->editionService->copyAssociatedInfo($templateEdition, $newEdition);
        }
    }

    /**
     * Support method for hierarchiesAction() -- process a single item.
     *
     * @param int $item Item ID
     */
    protected function processHierarchy(int $item): void
    {
        $targets = $this->itemsInCollectionService->getItemsForCollection($item);
        $editions = $this->editionService->getByItem($item);
        foreach ($editions as $edition) {
            foreach ($targets as $target) {
                $this->processHierarchyItem($edition->toArray(), $target);
            }
        }
        $this->itemsInCollectionService->deleteCollection($item);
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
        $process = $this->getPostParam('items');
        if (!empty($process)) {
            foreach ($process as $id) {
                $this->processHierarchy($id);
            }
        }
        return $this->renderTemplate(
            $request,
            $response,
            ['details' => $this->itemsInCollectionService->getAllCollections()]
        );
    }
}
