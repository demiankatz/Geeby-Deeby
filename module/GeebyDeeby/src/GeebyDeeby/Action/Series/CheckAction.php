<?php

/**
 * Series check action.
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

use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\Db\Service\EditionService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * Series check action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CheckAction extends AbstractSeriesEntityAction
{
    /**
     * Process the raw item stats retrieved from the database.
     *
     * @param array $results Raw stats
     */
    protected function analyzeItemStats(array $results): array
    {
        $vol = $lastVol = $minVol = $maxVol = $lastPos = $overallTotal = 0;
        $dupes = $missing = $missingVol = $min = $max = $total = [];
        foreach ($results as $current) {
            if ($current['Vol'] > $vol) {
                $vol = $current['Vol'];
                $lastPos = 0;
                if ($lastVol > 0) {
                    for ($i = $lastVol + 1; $i < $vol; $i++) {
                        $missingVol[] = $i;
                    }
                }
            }
            $pos = $current['Pos'];
            $overallTotal += $current['Total'];
            $total[$vol] = isset($total[$vol])
                ? $total[$vol] + $current['Total'] : $current['Total'];
            if ($current['Total'] > 1) {
                $dupes[$vol][$pos][] = $current['Rep'];
            }
            if ($lastPos > 0) {
                for ($i = $lastPos + 1; $i < $pos; $i++) {
                    $missing[$vol][] = $i;
                }
            }
            if (!isset($min[$vol])) {
                $min[$vol] = $pos;
            }
            if (!isset($max[$vol]) || $pos > $max[$vol]) {
                $max[$vol] = $pos;
            }
            if ($minVol == 0) {
                $minVol = $vol;
            }
            if ($maxVol < $vol) {
                $maxVol = $vol;
            }
            $lastPos = $pos;
            $lastVol = $vol;
        }
        return [
            'Different' =>  count($results),
            'Start' => $min,
            'End' => $max,
            'StartVol' => $minVol,
            'EndVol' => $maxVol,
            'Total' => $overallTotal,
            'TotalByVol' => $total,
            'Dupes' => $dupes,
            'Missing' => $missing,
            'MissingVol' => $missingVol,
        ];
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
        $params = $this->getSeriesTemplateParams();
        if (!$params) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'series/notfound');
        }
        $seriesId = $params['series']['Series_ID'];
        $editionService = $this->dbServiceManager->get(EditionService::class);
        $params['missingCreators'] = $editionService->getMissingCreators($seriesId);
        $params['missingCredits'] = $editionService->getMissingCredits($seriesId);
        $params['missingDates'] = $editionService->getMissingDates($seriesId);
        $params['dateStats'] = $editionService->getSeriesDateStats($seriesId);
        $params['itemStats'] = $this->analyzeItemStats($editionService->getSeriesItemStats($seriesId));
        return $this->renderTemplate($request, $response, $params);
    }
}
