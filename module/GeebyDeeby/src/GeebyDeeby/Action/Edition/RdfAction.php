<?php

/**
 * Edition RDF representation action.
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

namespace GeebyDeeby\Action\Edition;

use EasyRdf\Graph;
use EasyRdf\Resource;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edition RDF representation action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class RdfAction extends AbstractEditionEntityAction
{
    /**
     * RDF class for representing copies of editions (null to omit).
     */
    protected ?string $copyRdfClass = null;

    /*
     * Default predicate to use for credits, if no specific predicate is included
     * in the role data. (Null to omit predicate-free credits in RDF output).
     */
    protected ?string $defaultCreditPredicate = null;

    /**
     * RDF predicate for linking editions to copies (null to omit).
     */
    protected ?string $hasCopyPredicate = null;

    /**
     * RDF predicate for linking full text URIs to copies (null to omit).
     */
    protected ?string $fullTextPredicate = null;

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
     * Get the URI for a edition ID.
     *
     * @param int $id Edition ID
     */
    protected function getEditionUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('edition', ['id' => $id])
        );
    }

    /**
     * Get the URI for a person ID.
     *
     * @param int $id person ID
     */
    protected function getPersonUri(int $id): string
    {
        return $this->getServerUrlHelper()->getUrlForPath(
            $this->getRouteHelper()->getUrlFromRoute('person', ['id' => $id])
        );
    }

    /**
     * Add credits to an edition graph.
     *
     * @param Graph    $graph   Graph to populate
     * @param Resource $edition Edition graph to populate
     * @param array    $params  Parameter array populated with information.
     */
    protected function addCreditsToGraph(Graph $graph, Resource $edition, array $params): void
    {
        foreach ($params['credits'] ?? [] as $credit) {
            $personUri = $this->getPersonUri($credit['Person_ID']);
            $predicate = empty($credit['Edition_Credit_Predicate'])
                ? $this->defaultCreditPredicate
                : $credit['Edition_Credit_Predicate'];
            if (!empty($predicate)) {
                $edition->add($predicate, $graph->resource($personUri . '#name'));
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
    protected function addPrimaryResourceToGraph(Graph $graph, array $params, string|array $class = []): Resource
    {
        $id = $params['edition']['Edition_ID'];
        $uri = $this->getEditionUri($id);
        $edition = $graph->resource($uri, $class);
        $name = $params['edition']['Edition_Name'];
        $edition->set('rdf:label', $this->articlesHelper->formatTrailingArticles($name));
        foreach ($params['editionAttributes'] as $current) {
            if (!empty($current['Editions_Attribute_RDF_Property'])) {
                $edition->set(
                    $current['Editions_Attribute_RDF_Property'],
                    $current['Editions_Attribute_Value']
                );
            }
        }
        foreach ($params['oclcNumbers'] as $oclc) {
            $edition->add(
                'owl:sameAs',
                'http://www.worldcat.org/oclc/' . $oclc['OCLC_Number']
            );
        }
        if (!empty($this->copyRdfClass) && !empty($this->hasCopyPredicate)) {
            if (!empty($this->fullTextPredicate)) {
                foreach ($params['fullText'] as $i => $fullText) {
                    $copyUri = $uri . '#copy' . $i;
                    $copy = $graph->resource($copyUri, $this->copyRdfClass);
                    $edition->add($this->hasCopyPredicate, $copy);
                    $copy->set($this->fullTextPredicate, $fullText->getUrl());
                    $currentAttribs = $params['fullTextAttributes'][$fullText->getId()] ?? [];
                    foreach ($currentAttribs as $attr) {
                        $prop = $attr['Editions_Full_Text_Attribute_RDF_Property'];
                        if (!empty($prop)) {
                            $copy->set(
                                $prop,
                                $attr['Editions_Full_Text_Attribute_Value']
                            );
                        }
                    }
                }
            }
        }
        $this->addCreditsToGraph($graph, $edition, $params);
        return $edition;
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
        $params = $this->getEditionTemplateParamsWithExtraDetails();
        if ($params === null) {
            return $response->withStatus(404);
        }
        return $this->getRdfResponse($request, $response, $this->getGraph($params));
    }
}
