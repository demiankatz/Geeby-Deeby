<?php

/**
 * Edit edition preferred series title action.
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
use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition preferred series title action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class PreferredSeriesTitleAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param EditionService        $editionService  Edition database service
     * @param SeriesAltTitleService $altTitleService Series alternate title database service
     * @param ?UserEntityInterface  $user            Current logged-in user (or null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionService $editionService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesAltTitleService $altTitleService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
    }

    /**
     * Set a preferred series title.
     *
     * @param ResponseInterface $response Response
     */
    protected function setPreferredSeriesTitle(ResponseInterface $response): ResponseInterface
    {
        $editionId = $this->getRouteParam('id');
        $edition = $this->editionService->getByPrimaryKey($editionId);
        $titleId = $this->getPostParam('title_id', 'NEW');
        $titleText = trim($this->getPostParam('title_text'));

        if ($titleId == 'NEW') {
            if (empty($titleText)) {
                return $this->jsonDie($response, 'Title cannot be empty.');
            } else {
                $series = $edition->getSeries();
                if (!$series) {
                    return $this->jsonDie($response, 'Edition must be attached to a Series.');
                }
                $entity = $this->altTitleService->getBySeriesAndTitle($series, $titleText);
                if (!$entity) {
                    $entity = $this->altTitleService->createEntity()
                        ->setSeries($series)
                        ->setAltName($titleText);
                    $this->altTitleService->persistEntity($entity);
                }
                $titleId = $entity->getId();
                if (empty($titleId)) {
                    return $this->jsonDie($response, 'Problem inserting title.');
                }
            }
        }
        $edition->setPreferredSeriesAlternateTitle($titleId);
        $this->editionService->persistEntity($edition);
        return $this->jsonReportSuccess($response);
    }

    /**
     * Clear a preferred series title.
     *
     * @param ResponseInterface $response Response
     */
    protected function clearPreferredSeriesTitle(ResponseInterface $response): ResponseInterface
    {
        $editionId = $this->getRouteParam('id');
        $edition = $this->editionService->getByPrimaryKey($editionId);
        $edition->setPreferredSeriesAlternateTitle(null);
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
            return $this->setPreferredSeriesTitle($response);
        }
        if ($request->getMethod() === 'DELETE') {
            return $this->clearPreferredSeriesTitle($response);
        }
        $edition = $this->editionService->getByPrimaryKey($this->getRouteParam('id'))->toArray();
        $seriesAltTitles = $this->altTitleService->getAltTitles($edition['Series_ID']);
        $selected = $edition['Preferred_Series_AltName_ID'];
        return $this->renderTemplate(
            $request,
            $response,
            compact('edition', 'seriesAltTitles', 'selected'),
            'geeby-deeby/editedition/series-alt-title-select.phtml',
            false
        );
    }
}
