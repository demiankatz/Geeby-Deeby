<?php

/**
 * Edit edition preferred item title action.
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

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\ItemsAltTitleService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition preferred item title action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class PreferredItemTitleAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param EditionService       $editionService  Edition database service
     * @param ItemsAltTitleService $altTitleService Item alternate title database service
     * @param ?UserEntityInterface $user            Current logged-in user (or null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionService $editionService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected ItemsAltTitleService $altTitleService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
    }

    /**
     * Set a preferred item title.
     *
     * @param ResponseInterface $response Response
     */
    protected function setPreferredItemTitle(ResponseInterface $response): ResponseInterface
    {
        $editionId = $this->getRouteParam('id');
        $edition = $this->editionService->getByPrimaryKey($editionId);
        $titleId = $this->getPostParam('title_id', 'NEW');
        $titleText = trim($this->getPostParam('title_text'));

        if ($titleId == 'NEW') {
            if (empty($titleText)) {
                return $this->jsonDie($response, 'Title cannot be empty.');
            } else {
                $item = $edition->getItem();
                $result = $this->altTitleService->getByItemAndTitle($item, $titleText);
                if (!$result) {
                    $result = $this->altTitleService->createEntity()
                        ->setItem($item)
                        ->setAltName($titleText);
                    $this->altTitleService->persistEntity($result);
                }
                $titleId = $result->getId();
                if (!$titleId) {
                    return $this->jsonDie($response, 'Problem inserting title.');
                }
            }
        }
        $edition->setPreferredItemAlternateTitle($titleId);
        $this->editionService->persistEntity($edition);
        return $this->jsonReportSuccess($response);
    }

    /**
     * Clear a preferred item title.
     *
     * @param ResponseInterface $response Response
     */
    protected function clearPreferredItemTitle(ResponseInterface $response): ResponseInterface
    {
        $editionId = $this->getRouteParam('id');
        $edition = $this->editionService->getByPrimaryKey($editionId);
        $edition->setPreferredItemAlternateTitle(null);
        $this->editionService->persistEntity($edition);
        return $this->jsonReportSuccess($response);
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
        // Only content editors are allowed to do this....
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($newResponse) {
            return $newResponse;
        }
        if ($request->getMethod() === 'POST') {
            return $this->setPreferredItemTitle($response);
        }
        if ($request->getMethod() === 'DELETE') {
            return $this->clearPreferredItemTitle($response);
        }
        $edition = $this->editionService->getByPrimaryKey($this->getRouteParam('id'))->toArray();
        $itemAltTitles = $this->altTitleService->getAltTitles($edition['Item_ID']);
        $selected = $edition['Preferred_Item_AltName_ID'];
        return $this->renderTemplate(
            $request,
            $response,
            compact('edition', 'itemAltTitles', 'selected'),
            'geeby-deeby/editedition/item-alt-title-select.phtml',
            false
        );
    }
}
