<?php

/**
 * Tag RDF representation action.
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

namespace GeebyDeeby\Action\Tag;

use EasyRdf\Graph;
use EasyRdf\Resource;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Tag RDF representation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RdfAction extends AbstractTagEntityAction
{
    /**
     * Get the URI for a tag ID.
     *
     * @param int $id Tag ID
     */
    protected function getTagUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('tag', ['id' => $id])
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
        string|array $class = []
    ): Resource {
        $uri = $this->getTagUri($params['tag']['Tag_ID']);
        $tag = $graph->resource($uri, $class);
        $tag->set('rdf:label', $params['tag']['Tag']);
        foreach ($params['tagAttributes'] as $current) {
            if (!empty($current['Tags_Attribute_RDF_Property'])) {
                $tag->set(
                    $current['Tags_Attribute_RDF_Property'],
                    $current['Tags_Attribute_Value']
                );
            }
        }
        foreach ($params['relationshipsValues'] as $current) {
            if (!empty($current['predicate'])) {
                foreach ($current['values'] as $value) {
                    $tag->add(
                        $current['predicate'],
                        $this->getTagUri($value['Tag_ID'])
                    );
                }
            }
        }
        foreach ($params['uris'] as $uri) {
            $tag->add($uri['Predicate'], $graph->resource($uri['URI']));
        }
        return $tag;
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
        $params = $this->getTagTemplateParams();
        if ($params === null) {
            return $response->withStatus(404);
        }
        return $this->getRdfResponse($request, $response, $this->getGraph($params));
    }
}
