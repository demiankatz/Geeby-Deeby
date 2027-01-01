<?php

/**
 * Abstract collection list editing action.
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
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\CollectionService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * Abstract collection list editing action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractCollectionListAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
        parent::__construct();
    }

    /**
     * Edit a collection list.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     * @param string                 $list     List to edit (have/want/extra)
     */
    public function editList(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $list
    ): ResponseInterface {
        // Make sure user is logged in.
        if (!$this->user) {
            return $this->getHelper(RedirectHelper::class)->forceLogin($request, $response);
        }

        // Which item are we working with?
        $item = $this->getRouteParam('id');

        // Do we have a series ID?  If not, the user may need to pick one:
        $series = $this->getPostParam('series');
        if (null === $series) {
            $seriesOptions = $this->dbServiceManager->get(SeriesService::class)->getSeriesForItem($item, false);
            if (count($seriesOptions) > 1) {
                return $this->renderTemplate(
                    $request,
                    $response,
                    ['series' => $seriesOptions],
                    'geeby-deeby/item/collection-pick-series'
                );
            }
            $series = $seriesOptions[0]['Series_ID'];
        }

        // Check for an existing entry:
        $service = $this->dbServiceManager->get(CollectionService::class);

        // Has a comment been posted?  If so, process the request:
        $comment = $this->getPostParam('comment');
        if (null !== $comment) {
            if (null !== $this->getPostParam('delete')) {
                $service->deleteEntry($this->user, $item, $series, $list);
            } else {
                $service->updateEntry($this->user, $item, $series, $list, $comment);
            }
            return $this->getHelper(RedirectHelper::class)->redirectToRoute($response, 'item', ['id' => $item]);
        }

        // If we go this far, we need to prompt the user for more information:
        $existing = $service->getExistingEntry($this->user, $item, $series, $list);
        $params = ['list' => $list, 'existing' => $existing?->toArray(), 'series' => $series];
        return $this->renderTemplate($request, $response, $params, 'geeby-deeby/item/collection-add');
    }
}
