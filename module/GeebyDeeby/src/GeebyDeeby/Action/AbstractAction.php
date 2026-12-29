<?php

/**
 * Abstract base class for actions.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Action;

use Aura\Accept\AcceptFactory;
use Exception;
use GeebyDeeby\ActionHelper\HelperInterface;
use GeebyDeeby\ActionHelper\PluginManager as HelperPluginManager;
use GeebyDeeby\ActionHelper\ResponseHelper;
use GeebyDeeby\Http\RouteHelper;
use GeebyDeeby\Http\ServerUrlHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Abstract base class for actions.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractAction implements ActionInterface
{
    /**
     * Current request.
     */
    protected ?ServerRequestInterface $request = null;

    /**
     * Current response.
     */
    protected ?ResponseInterface $response = null;

    /**
     * Route helper.
     */
    protected ?RouteHelper $routeHelper = null;

    /**
     * Server URL helper.
     */
    protected ?ServerUrlHelper $serverUrlHelper = null;

    /**
     * Action helper plugin manager.
     */
    protected ?HelperPluginManager $helperPluginManager = null;

    /**
     * Constructor.
     */
    public function __construct()
    {
    }

    /**
     * Set helper plugin manager.
     *
     * @param HelperPluginManager $helperPluginManager Helper plugin manager
     */
    public function setHelperPluginManager(HelperPluginManager $helperPluginManager): static
    {
        $this->helperPluginManager = $helperPluginManager;
        return $this;
    }

    /**
     * Set route helper.
     *
     * @param RouteHelper $routeHelper Route helper
     */
    public function setRouteHelper(RouteHelper $routeHelper): static
    {
        $this->routeHelper = $routeHelper;
        return $this;
    }

    /**
     * Set server URL helper.
     *
     * @param ServerUrlHelper $serverUrlHelper Server URL helper
     */
    public function setServerUrlHelper(ServerUrlHelper $serverUrlHelper): static
    {
        $this->serverUrlHelper = $serverUrlHelper;
        return $this;
    }

    /**
     * Invoke the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $this->request = $request;
        $this->response = $response;

        $this->init();

        try {
            if ($actionConfigResponse = $this->validateActionConfig($request, $response)) {
                return $actionConfigResponse;
            }

            if ($preprocessResponse = $this->preprocessRequest($request, $response)) {
                return $preprocessResponse;
            }

            return $this->action($request, $response);
        } catch (Throwable $exception) {
            return $this->handleException($exception);
        }
    }

    /**
     * Initialize the action.
     */
    protected function init(): void
    {
        // This function is called in the beginning of action invocation for any initialization required.
    }

    /**
     * Check that everything is in order for the action to be executed.
     *
     * This method is executed in the very beginning of the action invocation before any permission checks etc.
     * It is meant for technical checks such as route-based configuration being correctly applied.
     * It may return a suitable response or throw an exception if there are issues.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    protected function validateActionConfig(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ?ResponseInterface {
        return null;
    }

    /**
     * Preprocess a request before the actual action is executed.
     *
     * This method is executed just before the actual action (i.e. after permission checks etc.).
     * It is meant for preprocessing of requests in a shared base class of multiple actions.
     * It may return a suitable response or throw an exception if there are issues.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    protected function preprocessRequest(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ?ResponseInterface {
        return null;
    }

    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    abstract protected function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface;

    /**
     * Handle an exception during action.
     *
     * @param Throwable $exception Exception
     */
    protected function handleException(Throwable $exception): ResponseInterface
    {
        // Default behavior; re-throw the exception:
        throw $exception;
    }

    /**
     * Check if method is POST.
     */
    protected function isPost(): bool
    {
        return $this->request->getMethod() === 'POST';
    }

    /**
     * Get a parameter from POST fields or query string.
     *
     * @param string            $param       Param name
     * @param array|string|null $default     Default value
     * @param bool              $preferQuery Prefer query param if both POST and query param is available?
     */
    protected function getPostOrQueryParam(
        string $param,
        array|string|null $default = null,
        bool $preferQuery = false
    ): array|string|null {
        if ($preferQuery) {
            return $this->getQueryParam($param)
                ?? $this->getPostParam($param)
                ?? $default;
        }
        return $this->getPostParam($param)
            ?? $this->getQueryParam($param)
            ?? $default;
    }

    /**
     * Get a parameter from POST fields.
     *
     * @param string            $param   Param name
     * @param array|string|null $default Default value
     */
    protected function getPostParam(string $param, array|string|null $default = null): array|string|null
    {
        return $this->request->getParsedBody()[$param] ?? $default;
    }

    /**
     * Get a parameter from query string.
     *
     * @param string            $param   Param name
     * @param array|string|null $default Default value
     */
    protected function getQueryParam(string $param, array|string|null $default = null): array|string|null
    {
        return $this->request->getQueryParams()[$param] ?? $default;
    }

    /**
     * Get a parameter from route match.
     *
     * @param string            $param   Param name
     * @param array|string|null $default Default value
     */
    protected function getRouteParam(string $param, array|string|null $default = null): array|string|null
    {
        return $this->request->getAttribute('route-match')?->getParam($param) ?? $default;
    }

    /**
     * Get a helper plugin.
     *
     * @param class-string<T> $name Name of plugin
     *
     * @template T
     *
     * @return T
     */
    protected function getHelper(string $name): HelperInterface
    {
        if (null === $this->helperPluginManager) {
            throw new Exception($this::class . ' action not properly initialized; helper plugin manager missing');
        }
        return $this->helperPluginManager->get($name);
    }

    /**
     * Get route helper.
     */
    protected function getRouteHelper(): RouteHelper
    {
        if (null === $this->routeHelper) {
            throw new Exception($this::class . ' action not properly initialized; route helper missing');
        }
        return $this->routeHelper;
    }

    /**
     * Get server URL helper.
     */
    protected function getServerUrlHelper(): ServerUrlHelper
    {
        if (null === $this->serverUrlHelper) {
            throw new Exception($this::class . ' action not properly initialized; server URL helper missing');
        }
        return $this->serverUrlHelper;
    }

    /**
     * What is the preferred requested media type? Returns null if no expected format is found.
     *
     * @param ServerRequestInterface $request  Request object
     * @param bool                   $forceRdf Should we FORCE some kind of RDF format, or allow the
     * possibility of HTML?
     */
    protected function getRequestedMediaFormat(ServerRequestInterface $request, bool $forceRdf = false): ?string
    {
        $factory = new AcceptFactory(['HTTP_ACCEPT' => $request->getHeaderLine('accept')]);
        $accept = $factory->newInstance();

        // Order of preference: earlier items in list are preferred; later items will only be chosen if they're
        // explicitly given a higher priority in the accept headers.
        $rdfForms = array_merge(
            $forceRdf ? [] : ['text/html'],
            [
                'text/turtle', 'application/x-turtle',  // Turtle
                'text/plain', 'application/n-triples',  // N-Triples
                'application/rdf+xml',                  // RDF-XML
            ]
        );
        $match = $accept->negotiateMedia($rdfForms);
        return $match ? $match->getValue() : null;
    }

    /**
     * Format an RDF response.
     *
     * @param ServerRequestInterface $request  Request object
     * @param ResponseInterface      $response Response object
     * @param \EasyRdf\Graph         $graph    Graph to output
     */
    protected function getRdfResponse(
        ServerRequestInterface $request,
        ResponseInterface $response,
        \EasyRdf\Graph $graph
    ): ResponseInterface {
        $requestedFormat = $this->getRequestedMediaFormat($request, true) ?? 'application/n-triples';
        switch ($requestedFormat) {
            case 'application/x-turtle':
            case 'text/turtle':
                $serialization = 'turtle';
                break;
            case 'application/rdf+xml':
                $serialization = 'rdfxml';
                break;
            default:
                $serialization = 'ntriples';
                break;
        }

        $response->getBody()->write($graph->serialise($serialization));
        return $response->withAddedHeader('Content-Type', $requestedFormat);
    }

    /**
     * Die with a JSON-encoded message.
     *
     * @param ResponseInterface $response Response object
     * @param string            $msg      The message to send back.
     * @param bool              $success  Success status
     */
    protected function jsonDie(ResponseInterface $response, string $msg, bool $success = false): ResponseInterface
    {
        $output = ['success' => $success, 'msg' => $msg];
        return $this->getHelper(ResponseHelper::class)->getJsonResponse($response, $output);
    }

    /**
     * Die with a JSON success status.
     *
     * @param ResponseInterface $response Response object
     */
    protected function jsonReportSuccess(ResponseInterface $response): ResponseInterface
    {
        return $this->jsonDie($response, 'Success', true);
    }
}
