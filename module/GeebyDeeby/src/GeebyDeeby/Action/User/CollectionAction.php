<?php

/**
 * User collection have/want list action.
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

namespace GeebyDeeby\Action\User;

use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\Db\Service\CollectionService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_string;

/**
 * User collection have/want list action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CollectionAction extends AbstractUserEntityAction
{
    /**
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        if (!($params = $this->getUserTemplateParams())) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'user/notfound');
        }
        $collection = $this->dbServiceManager->get(CollectionService::class)->getForUser(
            $params['user']['User_ID'],
            ['have', 'want'],
            true
        );
        // Format the data for more convenient display:
        $formatted = [];
        $seriesNames = [];
        foreach ($collection as $current) {
            $lang = $current['Language_Name'];
            $series = $current['Series_ID'];
            $seriesNames[$series] = $current['Series_Name'];
            // Convert enum to string if necessary:
            $type = is_string($current['Collection_Status'])
                ? $current['Collection_Status'] : $current['Collection_Status']->value;
            $formatted[$lang][$series][$type][] = $current;
        }
        $params['collection'] = $formatted;
        $params['seriesNames'] = $seriesNames;

        return $this->renderTemplate($request, $response, $params);
    }
}
