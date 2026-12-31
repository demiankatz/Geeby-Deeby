<?php

/**
 * Series comment action.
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

use DateTime;
use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\SeriesReviewService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Series comment action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class CommentAction extends AbstractSeriesEntityAction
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
        // Make sure user is logged in.
        if (!$this->user) {
            return $this->getHelper(RedirectHelper::class)->forceLogin($request, $response);
        }

        // Check for existing review.
        $service = $this->dbServiceManager->get(SeriesReviewService::class);
        $seriesId = $this->getRouteParam('id');
        $existing = $service->getByUserAndSeries($this->user, $seriesId);

        // Save comment if found.
        if ($request->getMethod() === 'POST') {
            $params = ['noChange' => false, 'series' => $seriesId];
            $review = $this->getPostParam('Review');
            if ($existing && $review == $existing->getReview()) {
                $params['noChange'] = true;
            } else {
                if (!$existing) {
                    $existing = $service->createEntity()
                        ->setUser($this->user)
                        ->setSeries($seriesId)
                        ->setAddedDate(new DateTime());
                }
                $existing->setIsApproved(false)->setReview($review);
                $service->persistEntity($existing);
            }
            return $this->renderTemplate($request, $response, $params, 'geeby-deeby/series/comment-submitted');
        }

        // Send review to the view.
        $review = $existing ? $existing->getReview() : '';
        $params = $this->getSeriesTemplateParams(compact('review'));
        if (!$params) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'series/notfound');
        }
        return $this->renderTemplate($request, $response, $params);
    }
}
