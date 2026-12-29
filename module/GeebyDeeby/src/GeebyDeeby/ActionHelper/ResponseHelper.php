<?php

/**
 * Action helper for generating responses.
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
 * @package  Action_Helper
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\ActionHelper;

use Psr\Http\Message\ResponseInterface;

/**
 * Action helper for generating responses.
 *
 * @category GeebyDeeby
 * @package  Action_Helper
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ResponseHelper implements HelperInterface
{
    /**
     * Get a response with the AJAX output data.
     *
     * @param ResponseInterface $response     Response
     * @param string            $type         Content type to output
     * @param mixed             $data         The response data
     * @param ?int              $httpCode     A custom HTTP Status Code or null for default (200)
     * @param bool              $allowCaching Allow the response to be cached (defaults to false)?
     * @param int               $jsonFlags    Additional flags for json_encode
     *
     * @throws \Exception
     */
    public function getAjaxResponse(
        ResponseInterface $response,
        string $type,
        mixed $data,
        ?int $httpCode = null,
        bool $allowCaching = false,
        int $jsonFlags = 0
    ): ResponseInterface {
        $response = $response->withHeader('Content-Type', $type);
        if (!$allowCaching) {
            $response = $response->withHeader('Cache-Control', 'no-cache, must-revalidate')
                ->withHeader('Expires', 'Mon, 26 Jul 1997 05:00:00 GMT');
        }
        if ($httpCode !== null) {
            $response = $response->withStatus($httpCode);
        }
        $response->getBody()->write($this->formatContent($type, $data, $httpCode, $jsonFlags));
        return $response;
    }

    /**
     * Get a response with JSON output data.
     *
     * @param ResponseInterface $response     Response
     * @param mixed             $data         The response data
     * @param ?int              $httpCode     A custom HTTP Status Code or null for default (200)
     * @param bool              $allowCaching Allow the response to be cached (defaults to false)?
     * @param int               $jsonFlags    Additional flags for json_encode
     *
     * @throws \Exception
     */
    public function getJsonResponse(
        ResponseInterface $response,
        mixed $data,
        ?int $httpCode = null,
        bool $allowCaching = false,
        int $jsonFlags = 0
    ): ResponseInterface {
        return $this->getAjaxResponse(
            $response,
            'application/json',
            $data,
            $httpCode,
            $allowCaching,
            $jsonFlags
        );
    }

    /**
     * Add CORS headers to a response.
     *
     * @param ResponseInterface $response         Response
     * @param array             $allowedMethods   Allowed HTTP methods
     * @param array             $allowedHeaders   Allowed HTTP headers
     * @param string            $allowedOrigin    Allowed origin (see
     * https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Access-Control-Allow-Origin for details)
     * @param bool              $allowCredentials Whether credentials are allowed
     * @param int               $maxAge           Maximum time in seconds the information from a preflight request
     * can be cached
     */
    public function addCorsHeaders(
        ResponseInterface $response,
        array $allowedMethods = ['GET', 'POST', 'OPTIONS'],
        array $allowedHeaders = [],
        string $allowedOrigin = '*',
        bool $allowCredentials = false,
        int $maxAge = 86400
    ): ResponseInterface {
        $response = $response
            ->withHeader('Access-Control-Allow-Methods', implode(', ', $allowedMethods))
            ->withHeader('Access-Control-Allow-Origin', $allowedOrigin)
            ->withHeader('Access-Control-Max-Age', (string)$maxAge);

        if ($allowedHeaders) {
            $response = $response->withHeader('Access-Control-Allow-Headers', implode(', ', $allowedHeaders));
        }
        if ('*' !== $allowedOrigin) {
            $response = $response->withHeader('Vary', 'Origin');
        }
        if ($allowCredentials) {
            // Note: true is the only valid value; false must not be used.
            $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
        }
        return $response;
    }

    /**
     * Format the content of a response based on the response type.
     *
     * @param string $type      Content-type of output
     * @param mixed  $data      The response data
     * @param ?int   $httpCode  A custom HTTP Status Code
     * @param int    $jsonFlags Additional flags for json_encode
     *
     * @throws \Exception
     */
    protected function formatContent(
        string $type,
        mixed $data,
        ?int $httpCode,
        int $jsonFlags = 0
    ): string {
        switch ($type) {
            case 'application/javascript':
            case 'application/json':
                return json_encode($data, $jsonFlags);
            case 'text/plain':
                return ((null !== $httpCode && $httpCode >= 400) ? 'ERROR ' : 'OK ') . $data;
            case 'text/html':
            case 'text/xml':
                return $data ?: '';
            default:
                throw new \Exception("Unsupported content type: $type");
        }
    }
}
