<?php

/**
 * Edit edition preferred publisher action.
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
use GeebyDeeby\Db\Service\SeriesPublisherService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit edition preferred publisher action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class PreferredPublisherAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param EditionService         $editionService         Edition database service
     * @param SeriesPublisherService $seriesPublisherService Series publisher database service
     * @param ?UserEntityInterface   $user                   Current logged-in user (or null if none)
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected EditionService $editionService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected SeriesPublisherService $seriesPublisherService,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
    }

    /**
     * Set a preferred publisher.
     *
     * @param ResponseInterface $response Response
     */
    protected function setPreferredPublisher(ResponseInterface $response): ResponseInterface
    {
        $editionId = $this->getRouteParam('id');
        $pubId = $this->getPostParam('pub_id');
        $edition = $this->editionService->getByPrimaryKey($editionId);
        $edition->setPreferredPublisher(empty($pubId) ? null : (int)$pubId);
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
            return $this->setPreferredPublisher($response);
        }
        $edition = $this->editionService->getByPrimaryKey($this->getRouteParam('id'))->toArray();
        $publishers = $this->seriesPublisherService->getPublishersForSeries($edition['Series_ID']);
        $selected = $edition['Preferred_Series_Publisher_ID'];
        return $this->renderTemplate(
            $request,
            $response,
            compact('edition', 'publishers', 'selected'),
            'geeby-deeby/editedition/series-publisher-select.phtml',
            false
        );
    }
}
