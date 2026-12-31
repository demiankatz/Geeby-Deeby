<?php

/**
 * Series RDF representation action.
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

namespace GeebyDeeby\Action\Series;

use EasyRdf\Graph;
use EasyRdf\Resource;
use GeebyDeeby\Db\Service\SeriesService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Series RDF representation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RdfAction extends AbstractSeriesEntityAction
{
    /**
     * Return the RDF class(es) used for series, if any.
     *
     * @return string[]
     */
    protected function getSeriesRdfClass(): array
    {
        return [];
    }

    /**
     * Get the URI for a series ID.
     *
     * @param int $id Series ID
     */
    protected function getSeriesUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('series', ['id' => $id])
        );
    }

    /**
     * Create a series resource for inclusion in the list.
     *
     * @param Graph $graph  Graph to update
     * @param array $series Series data to update graph with
     */
    protected function addSeriesToGraph(Graph $graph, array $series): Resource
    {
        $id = $series['Series_ID'];
        $uri = $this->getSeriesUri($id);
        $seriesResource = $graph->resource($uri, $this->getSeriesRdfClass());
        $name = $series['Series_Name'];
        $seriesResource->set(
            'dcterms:title',
            $this->articlesHelper->formatTrailingArticles($name)
        );
        return $seriesResource;
    }

    /**
     * Get an RDF graph of all series.
     */
    protected function getRdfList(): Graph
    {
        $list = $this->dbServiceManager->get(SeriesService::class)->getList();
        $graph = new \EasyRdf\Graph();
        foreach ($list as $series) {
            $this->addSeriesToGraph($graph, $series);
        }
        return $graph;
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
        $id = $params['series']['Series_ID'];
        $uri = $this->getSeriesUri($id);
        $series = $graph->resource($uri, (array)$class + $this->getSeriesRdfClass());
        foreach ($params['seriesAttributes'] as $current) {
            if (!empty($current['Series_Attribute_RDF_Property'])) {
                $series->set(
                    $current['Series_Attribute_RDF_Property'],
                    $current['Series_Attribute_Value']
                );
            }
        }
        foreach ($params['relationshipsValues'] as $current) {
            if (!empty($current['predicate'])) {
                foreach ($current['values'] as $value) {
                    $series->add(
                        $current['predicate'],
                        $this->getSeriesUri($value['Series_ID'])
                    );
                }
            }
        }
        $name = $params['series']['Series_Name'];
        $series->set('dcterms:title', $this->articlesHelper->formatTrailingArticles($name));
        return $series;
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
        // Special case -- no ID means show series list:
        $id = $this->getRouteParam('id');
        if (null === $id) {
            return $this->getRdfResponse($request, $response, $this->getRdfList());
        }

        $params = $this->getSeriesTemplateParamsWithExtraDetails();
        if ($params === null) {
            return $response->withStatus(404);
        }
        return $this->getRdfResponse($request, $response, $this->getGraph($params));
    }
}
