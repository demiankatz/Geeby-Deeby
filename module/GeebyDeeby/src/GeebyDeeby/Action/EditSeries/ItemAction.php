<?php

/**
 * Edit series item link action.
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

namespace GeebyDeeby\Action\EditSeries;

use GeebyDeeby\Action\AbstractEditLinkAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit series item link action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ItemAction extends AbstractEditLinkAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     * @param bool                 $groupByMaterial  Should we group series entries by material type?
     * @param Articles             $articlesHelper   Articles helper
     */
    public function __construct(
        PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        ?UserEntityInterface $user,
        #[Autowire(service: 'Config', path: 'geeby-deeby/groupSeriesByMaterialType', default: true)]
        protected bool $groupByMaterial,
        protected Articles $articlesHelper
    ) {
        parent::__construct($dbServiceManager, $user);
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
        $editionService = $this->dbServiceManager->get(EditionService::class);

        // Special case: delete editions differently from other links:
        if ($request->getMethod() === 'DELETE') {
            // Only content editors are allowed to do this....
            $newResponse = $this->getHelper(RedirectHelper::class)
                ->checkPermission($request, $response, $this->user, 'Content_Editor');
            if ($newResponse) {
                return $newResponse;
            }
            try {
                $editionService->safeDelete($this->getRouteParam('extra'));
            } catch (\Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }

        $series = $this->dbServiceManager->get(SeriesService::class)->getByPrimaryKey(
            $this->getRouteParam('id')
        );
        $edName = $this->articlesHelper->articleAwareAppend($series->getSeriesName(), ' edition');
        $listCallback = $this->groupByMaterial ? 'getItemsForSeriesGroupedByMaterial' : 'getItemsForSeries';
        return $this->handleGenericLink(
            $request,
            $response,
            EditionService::class,
            'setSeries',
            'setItem',
            'item_list',
            $listCallback,
            'geeby-deeby/editseries/item-list.phtml',
            ['setEditionName' => $edName],
            [$editionService, 'insertSeriesEditionCallback']
        );
    }
}
