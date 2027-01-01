<?php

/**
 * Item RDF representation action.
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

use EasyRdf\Graph;
use EasyRdf\Resource;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Service\MaterialTypeService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Item RDF representation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RdfAction extends AbstractItemEntityAction
{
    /**
     * Default predicate to use for creators, if no specific predicate is included
     * in the role data. (Null to omit predicate-free creators in RDF output).
     */
    protected ?string $defaultCreatorPredicate = null;

    /**
     * Constructor.
     *
     * @param PluginManager $dbServiceManager Database service manager
     * @param Articles      $articlesHelper   Articles helper
     */
    #[Autowire]
    public function __construct(
        PluginManager $dbServiceManager,
        protected Articles $articlesHelper
    ) {
        parent::__construct($dbServiceManager);
    }

    /**
     * Get the URI for a item ID.
     *
     * @param int $id Item ID
     */
    protected function getItemUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('item', ['id' => $id])
        );
    }

    /**
     * Get the URI for a person ID.
     *
     * @param int $id Person ID
     */
    protected function getPersonUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('person', ['id' => $id])
        );
    }

    /**
     * Add creators to an item graph.
     *
     * @param Graph    $graph  Graph to populate
     * @param Resource $item   Item graph to populate
     * @param array    $params View parameters populated with information.
     */
    protected function addCreatorsToGraph(Graph $graph, Resource $item, array $params): void
    {
        foreach ($params['creators'] ?? [] as $creator) {
            $personUri = $this->getPersonUri($creator['Person_ID']);
            $predicate = empty($creator['Item_Creator_Predicate'])
                ? $this->defaultCreatorPredicate
                : $creator['Item_Creator_Predicate'];
            if (!empty($predicate)) {
                $item->add($predicate, $graph->resource($personUri));
            }
        }
    }

    /**
     * Build the primary resource in an RDF graph.
     *
     * @param Graph           $graph  Graph to populate
     * @param array           $params Template parameters
     * @param string|string[] $class  Class(es) for resource.
     */
    protected function addPrimaryResourceToGraph(
        Graph $graph,
        array $params,
        string|array $class = []
    ): Resource {
        $id = $params['item']['Item_ID'];
        $uri = $this->getItemUri($id);

        $type = $this->dbServiceManager->get(MaterialTypeService::class)
            ->getByPrimaryKey($params['item']['Material_Type_ID']);
        if ($rdfClass = $type->getRdfClass()) {
            $class = (array)$class;
            $class[] = $rdfClass;
        }
        $item = $graph->resource($uri, $class);
        $name = $params['item']['Item_Name'];
        $item->set('dcterms:title', $this->articlesHelper->formatTrailingArticles($name));
        foreach ($params['itemAttributes'] as $current) {
            if (!empty($current['Items_Attribute_RDF_Property'])) {
                $item->set(
                    $current['Items_Attribute_RDF_Property'],
                    $current['Items_Attribute_Value']
                );
            }
        }
        foreach ($params['relationshipsValues'] as $current) {
            if (!empty($current['predicate'])) {
                foreach ($current['values'] as $value) {
                    $item->add(
                        $current['predicate'],
                        $this->getItemUri($value['Item_ID'])
                    );
                }
            }
        }
        $this->addCreatorsToGraph($graph, $item, $params);
        return $item;
    }

    /**
     * Build an RDF graph from the available data.
     *
     * @param array $params Template parameters
     */
    protected function getGraph(array $params): Graph
    {
        $graph = new Graph();
        $this->addPrimaryResourceToGraph($graph, $params);
        return $graph;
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
        $params = $this->getItemTemplateParamsWithExtraDetails();
        if ($params === null) {
            return $response->withStatus(404);
        }
        return $this->getRdfResponse($request, $response, $this->getGraph($params));
    }
}
