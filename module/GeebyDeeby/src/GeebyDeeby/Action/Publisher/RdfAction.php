<?php

/**
 * Publisher RDF representation action.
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

namespace GeebyDeeby\Action\Publisher;

use EasyRdf\Graph;
use EasyRdf\Resource;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Publisher RDF representation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RdfAction extends AbstractPublisherEntityAction
{
    /**
     * Get the URI for a publisher ID.
     *
     * @param int $id Publisher ID
     */
    protected function getPublisherUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('publisher', ['id' => $id])
        );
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
        string|array $class = 'foaf:Organization'
    ): Resource {
        $uri = $this->getPublisherUri($params['publisher']['Publisher_ID']);
        $publisher = $graph->resource($uri, $class);
        $publisher->set('rdf:label', $params['publisher']['Publisher']);
        foreach ($params['uris'] as $uri) {
            $publisher->add($uri['Predicate'], $graph->resource($uri['URI']));
        }
        return $publisher;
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
        $params = $this->getPublisherTemplateParams();
        if ($params === null) {
            return $response->withStatus(404);
        }
        return $this->getRdfResponse($request, $response, $this->getGraph($params));
    }
}
