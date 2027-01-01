<?php

/**
 * Abstract base class for actions that render templates.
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

use Exception;
use GeebyDeeby\View\Renderer\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Abstract base class for actions that render templates.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractTemplateRenderingAction extends AbstractAction
{
    /**
     * Template renderer.
     */
    protected ?TemplateRendererInterface $templateRenderer = null;

    /**
     * Set template renderer.
     *
     * @param TemplateRendererInterface $templateRenderer Template renderer
     */
    public function setTemplateRenderer(TemplateRendererInterface $templateRenderer): static
    {
        $this->templateRenderer = $templateRenderer;
        return $this;
    }

    /**
     * Handle an exception during action.
     *
     * @param Throwable $exception Exception
     */
    protected function handleException(Throwable $exception): ResponseInterface
    {
        $message = 'An error occurred during execution; please try again later.';
        return $this->renderErrorPage(
            $this->request,
            $this->response,
            compact('exception', 'message')
        );
    }

    /**
     * Render a template and return the result in the response object.
     *
     * @param ServerRequestInterface $request   Request
     * @param ResponseInterface      $response  Response object
     * @param array                  $params    Template parameters
     * @param ?string                $template  Template name, or null to use default for the action
     * @param bool                   $useLayout Render full page with the layout?
     */
    protected function renderTemplate(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = [],
        ?string $template = null,
        bool $useLayout = true
    ): ResponseInterface {
        return $this->getTemplateRenderer()->renderTemplate($request, $response, $template, $params, [], $useLayout);
    }

    /**
     * Render an error template and return the result in the response object.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response object
     * @param array                  $params   Template parameters
     */
    protected function renderErrorPage(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params
    ): ResponseInterface {
        return $this->getTemplateRenderer()->renderErrorPage($request, $response, $params);
    }

    /**
     * Render a "not found" template and return the result in the response object.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response object
     * @param array                  $params   Template parameters
     */
    protected function renderNotFoundPage(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $params = []
    ): ResponseInterface {
        return $this->getTemplateRenderer()->renderNotFoundPage($request, $response, $params);
    }

    /**
     * Get template renderer.
     */
    protected function getTemplateRenderer(): TemplateRendererInterface
    {
        if (null === $this->templateRenderer) {
            throw new Exception($this::class . ' action not properly initialized; template renderer missing');
        }
        return $this->templateRenderer;
    }

    /**
     * Is the provided request an AJAX request?
     *
     * @param ServerRequestInterface $request Request object
     */
    protected function isAjaxRequest(ServerRequestInterface $request): bool
    {
        $header = $request->getHeaderLine('X-Requested-With');
        return $header === 'XMLHttpRequest';
    }
}
