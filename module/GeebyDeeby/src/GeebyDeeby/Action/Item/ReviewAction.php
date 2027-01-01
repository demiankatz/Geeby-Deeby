<?php

/**
 * Submit/edit item review action.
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

namespace GeebyDeeby\Action\Item;

use DateTime;
use GeebyDeeby\ActionHelper\ForwardHelper;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Service\ItemsReviewService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Submit/edit item review action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ReviewAction extends AbstractItemEntityAction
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
        $itemId = $this->getRouteParam('id');
        $reviewsService = $this->dbServiceManager->get(ItemsReviewService::class);
        $existing = $reviewsService->getByUserAndItem($this->user, $itemId);

        // Save review if found.
        if ($request->getMethod() === 'POST') {
            $params = ['noChange' => false, 'item' => $itemId];
            $review = $this->getPostParam('Review');
            if ($existing && $review == $existing->getReview()) {
                $params['noChange'] = true;
            } else {
                if (!$existing) {
                    $existing = $reviewsService->createEntity()
                        ->setUser($this->user)
                        ->setItem($itemId)
                        ->setAddedDate(new DateTime());
                }
                $existing->setReview($review)->setIsApproved(false);
                $reviewsService->persistEntity($existing);
            }
            return $this->renderTemplate($request, $response, $params, 'geeby-deeby/item/review-submitted');
        }

        // Send review to the view.
        $review = $existing ? $existing->getReview() : '';
        $params = $this->getItemTemplateParams(compact('review'));
        if (!$params) {
            return $this->getHelper(ForwardHelper::class)->forwardTo($request, $response, 'series/notfound');
        }
        return $this->renderTemplate($request, $response, $params);
    }
}
