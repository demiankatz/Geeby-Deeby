<?php

/**
 * Abstract base class for link editing actions.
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

namespace GeebyDeeby\Action;

use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function in_array;
use function is_callable;

/**
 * Abstract base class for link editing actions.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractEditLinkAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
        parent::__construct();
    }

    /**
     * Handle generic linking between two items using a database service.
     *
     * @param ServerRequestInterface $request                  Request object
     * @param ResponseInterface      $response                 Response object
     * @param string                 $serviceName              Name of database service to leverage
     * @param ?string                $primarySetter            Name of entity setter whose value is in 'id'
     * route parameter (null to disable creation)
     * @param ?string                $secondarySetter          Name of entity setter whose value is in 'extra'
     * route parameter (null to disable creation)
     * @param string                 $listVariable             Name of view variable for list used when displaying
     * existing links
     * @param string                 $listMethod               Name of method on table class to call for list
     * assignment
     * @param string                 $listTemplate             Name of template to use for displaying list
     * @param array                  $extraFields              Extra fields to insert with the link (optional).
     * Values will also be passed to retrieveLinkMethod as params 3+.
     * @param ?callable              $insertCallback           Callback function when inserting a new row
     * @param string                 $retrieveLinkMethod       Name of service method to fetch a link using
     * primary/secondary values
     * @param bool                   $invertRetrieveLinkParams Should we invert the order of params 1-2 on
     * retrieveLinkMethod?
     */
    public function handleGenericLink(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $serviceName,
        ?string $primarySetter,
        ?string $secondarySetter,
        string $listVariable,
        string $listMethod,
        string $listTemplate,
        array $extraFields = [],
        ?callable $insertCallback = null,
        string $retrieveLinkMethod = 'retrieveLink',
        bool $invertRetrieveLinkParams = false
    ): ResponseInterface {
        $redirect = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($redirect) {
            return $redirect;
        }
        $primary = $this->getRouteParam('id');
        $secondary = $this->getRouteParam('extra');
        $service = $this->dbServiceManager->get($serviceName);
        if (!empty($primary) && !empty($secondary)) {
            try {
                if (in_array($request->getMethod(), ['PUT', 'POST'])) {
                    if (!$primarySetter || !$secondarySetter) {
                        return $this->jsonDie(
                            $response,
                            'Primary and secondary setters must be configured to support PUT/POST'
                        );
                    }
                    $entity = $service->createEntity();
                    $entity->$primarySetter($primary);
                    $entity->$secondarySetter($secondary);
                    foreach ($extraFields as $extraSetter => $extraValue) {
                        $entity->$extraSetter($extraValue);
                    }
                    $service->persistEntity($entity);
                    if (is_callable($insertCallback)) {
                        $insertCallback($entity);
                    }
                } elseif ($request->getMethod() === 'DELETE') {
                    if (!is_callable([$service, $retrieveLinkMethod])) {
                        return $this->jsonDie($response, "$serviceName lacks $retrieveLinkMethod method");
                    }
                    $link = $invertRetrieveLinkParams
                        ? $service->$retrieveLinkMethod($secondary, $primary, ...array_values($extraFields))
                        : $service->$retrieveLinkMethod($primary, $secondary, ...array_values($extraFields));
                    if (!$link) {
                        return $this->jsonDie(
                            $response,
                            "Could not retrieve $serviceName link using $primary / $secondary"
                        );
                    }
                    $service->deleteEntity($link);
                } else {
                    return $this->jsonDie($response, 'Unexpected method');
                }
                return $this->jsonReportSuccess($response);
            } catch (\Exception $e) {
                return $this->jsonDie($response, 'Problem saving changes: ' . $e->getMessage());
            }
        }

        // If we got this far, display a list:
        $params = [$listVariable => $service->$listMethod($primary)];
        return $this->renderTemplate($request, $response, $params, $listTemplate, false);
    }
}
