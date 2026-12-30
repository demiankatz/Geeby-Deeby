<?php

/**
 * Search index action.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012-2026.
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

namespace GeebyDeeby\Action\Search;

use GeebyDeeby\ActionHelper\ForwardHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function strlen;

/**
 * Search index action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractSearchAction
{
    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    protected function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        // Grab input and store it in the GlobalsContainer:
        $type = $this->globals['type'] = $this->getQueryParam('SearchType', '');
        $query = $this->globals['query'] = $this->getQueryParam('SearchQuery', '');

        // Validate query length:
        if (strlen($query) < 3) {
            return $this->renderTemplate(
                $request,
                $response,
                ['error' => 'Search string must be at least 3 characters long.']
            );
        }

        // Whitelist of valid type actions:
        $type = strtolower($type);
        switch ($type) {
            case 'isbn':
            case 'keyword':
            case 'person':
            case 'title':
                return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, "search/$type");
        }

        // If we got this far, no valid type was found:
        return $this->renderTemplate(
            $request,
            $response,
            ['error' => 'This search type is unsupported.']
        );
    }
}
