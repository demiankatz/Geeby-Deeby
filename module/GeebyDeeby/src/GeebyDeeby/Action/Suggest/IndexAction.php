<?php

/**
 * Autosuggestion action.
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

namespace GeebyDeeby\Action\Suggest;

use GeebyDeeby\Action\AbstractAction;
use GeebyDeeby\Db\Entity\EntityInterface;
use GeebyDeeby\Db\Service\EditionService;
use GeebyDeeby\Db\Service\ItemService;
use GeebyDeeby\Db\Service\NoteService;
use GeebyDeeby\Db\Service\PersonService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\PredicateService;
use GeebyDeeby\Db\Service\PublisherService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeeby\Db\Service\TagService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_callable;

/**
 * Autosuggestion action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractAction
{
    /**
     * Constructor.
     *
     * @param PluginManager $dbServiceManager Database service plugin manager
     */
    #[Autowire]
    public function __construct(protected PluginManager $dbServiceManager)
    {
    }

    /**
     * Format an array into a suggestion, assuming the array has an ID field and a display field.
     *
     * @param EntityInterface|array $suggestion Suggestion to format
     */
    protected function formatSuggestionArray(EntityInterface|array $suggestion): string
    {
        if ($suggestion instanceof EntityInterface && method_exists($suggestion, 'getDisplayName')) {
            return $suggestion->getPrimaryKeyValue() . ': ' . $suggestion->getDisplayName() . "\n";
        }
        $id = $display = 'ERROR - MISSING';
        foreach ($suggestion as $key => $value) {
            if (str_ends_with($key, '_ID')) {
                $id = $value;
            } else {
                $display = $value;
            }
        }
        return "$id: $display\n";
    }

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
        $serviceMap = [
            'edition' => EditionService::class,
            'item' => ItemService::class,
            'note' => NoteService::class,
            'person' => PersonService::class,
            'predicate' => PredicateService::class,
            'publisher' => PublisherService::class,
            'series' => SeriesService::class,
            'tag' => TagService::class,
        ];
        $serviceName = strtolower($this->getRouteParam('table'));
        $service = $this->dbServiceManager->get($serviceMap[$serviceName] ?? 'undefined');
        if (!$service || !is_callable([$service, 'getSuggestions'])) {
            throw new \Exception('Suggestions not supported.');
        }
        $suggestions = $service->getSuggestions(
            $this->getQueryParam('q'),
            $this->getQueryParam('limit')
        );
        $responseText = '';
        foreach ($suggestions as $current) {
            $responseText .= $this->formatSuggestionArray($current);
        }
        $response->getBody()->write($responseText);
        return $response->withHeader('Content-Type', 'text/plain');
    }
}
