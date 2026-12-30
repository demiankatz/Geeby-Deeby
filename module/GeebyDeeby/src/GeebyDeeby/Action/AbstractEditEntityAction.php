<?php

/**
 * Abstract base class for entity editing actions.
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
use GeebyDeeby\Db\Entity\EntityInterface;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

use function is_callable;
use function is_object;

/**
 * Abstract base class for entity editing actions.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractEditEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * The last affected entity, if any.
     */
    protected ?EntityInterface $affectedEntity;

    /**
     * Did the user have permission to perform the action?
     */
    protected bool $permissionWasGranted = false;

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
     * Is the type a database entity?
     *
     * @param ReflectionParameter $param Parameter to check
     */
    protected function isEntityType(ReflectionParameter $param): bool
    {
        $paramType = $param->getType();
        if ($paramType instanceof ReflectionUnionType) {
            $types = $paramType->getTypes();
            foreach ($types as $type) {
                if (is_subclass_of($type->getName(), EntityInterface::class)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Is the type a nullable int?
     *
     * @param ReflectionParameter $param Parameter to check
     */
    protected function isNullableIntType(ReflectionParameter $param): bool
    {
        $paramType = $param->getType();
        return $paramType instanceof ReflectionNamedType
            && $paramType->getName() === 'int'
            && $paramType->allowsNull();
    }

    /**
     * Cast input value to an appropriate type based on examination of the setter method.
     *
     * @param string          $value           Value to format
     * @param ReflectionClass $reflectionClass Reflection of entity class
     * @param string          $method          Method to check
     */
    protected function autocastType(string $value, ReflectionClass $reflectionClass, string $method): string|int|null
    {
        $reflectionMethod = $reflectionClass->getMethod($method);
        $firstParam = $reflectionMethod->getParameters()[0];

        // Handle IDs and nullable ints intelligently: empty value should be treated as null and
        // other values should be converted to integers!
        if ($this->isEntityType($firstParam) || $this->isNullableIntType($firstParam)) {
            return empty($value) ? null : (int)$value;
        }
        return $value;
    }

    /**
     * Support method for handleGenericItem() -- save.
     *
     * @param ResponseInterface $response                Response object
     * @param string            $serviceName             Service name to load list from
     * @param array             $assignMap               Map of POST fields => object properties for saving
     * @param string            $idField                 POST/Route field for unique ID
     * @param ?callable         $extraProcessingCallback Callback to apply extra entity processing before saving
     */
    protected function saveGenericItem(
        ResponseInterface $response,
        string $serviceName,
        array $assignMap,
        string $idField = 'id',
        ?callable $extraProcessingCallback = null
    ): ResponseInterface {
        // Extract values from the POST fields:
        $id = $this->getRouteParam(
            $idField,
            $this->getPostParam($idField, 'NEW')
        );
        $id = $id == 'NEW' ? false : (int)$id;

        // Attempt to save changes:
        $service = $this->dbServiceManager->get($serviceName);
        $entity = $id === false ? $service->createEntity() : $service->getByPrimaryKey($id);
        if (!is_object($entity)) {
            return $this->jsonDie($response, 'Problem loading row');
        }
        $reflectionClass = new ReflectionClass($entity);
        foreach ($assignMap as $post => $method) {
            $value = trim($this->getPostParam($post));
            $entity->$method($this->autocastType($value, $reflectionClass, $method));
        }
        $problem = is_callable([$service, 'getValidationError'])
            ? $service->getValidationError($entity)
            : "$serviceName is missing getValidationError implementation.";
        if ($problem) {
            return $this->jsonDie($response, $problem);
        }
        try {
            if ($extraProcessingCallback) {
                $extraProcessingCallback($entity);
            }
            $service->persistEntity($entity);
        } catch (\Exception $e) {
            return $this->jsonDie($response, 'Problem saving changes: ' . $e->getMessage());
        }

        // If we made it this far, we can report success:
        $finalResponse = $this->jsonReportSuccess($response);
        $this->affectedEntity = $entity;
        return $finalResponse;
    }

    /**
     * Support method for handleGenericItem() -- delete record.
     *
     * @param ResponseInterface $response    Response object
     * @param string            $serviceName Database service to delete item from.
     */
    protected function deleteGenericItem(ResponseInterface $response, string $serviceName): ResponseInterface
    {
        try {
            $id = $this->getRouteParam('id');
            $service = $this->dbServiceManager->get($serviceName);
            if (!is_callable([$service, 'getByPrimaryKey'])) {
                throw new \Exception('Cannot retrieve entities from ' . $service);
            }
            $entity = $service->getByPrimaryKey($id);
            $service->deleteEntity($entity);
        } catch (\Exception $e) {
            return $this->jsonDie($response, $e->getMessage());
        }
        $finalResponse = $this->jsonReportSuccess($response);
        $this->affectedEntity = $entity;
        return $finalResponse;
    }

    /**
     * Support method for handleGenericItem() -- show form.
     *
     * @param ServerRequestInterface $request                    Request object
     * @param ResponseInterface      $response                   Response object
     * @param string                 $serviceName                Database service to load item from
     * @param string                 $assignTo                   Variable to assign form data to
     * @param ?string                $nonAjaxTemplate            Custom template to use in non-AJAX mode
     * @param ?callable              $nonAjaxExtraParamsCallback Callback to apply extra params in non-AJAX mode
     * @param ?callable              $extraParamsCallback        Callback to apply extra params unconditionally
     */
    protected function showGenericItem(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $serviceName,
        string $assignTo,
        ?string $nonAjaxTemplate = null,
        ?callable $nonAjaxExtraParamsCallback = null,
        ?callable $extraParamsCallback = null
    ): ResponseInterface {
        $id = $this->getRouteParam('id', 'NEW');
        $id = $rawId = $id == 'NEW' ? null : (int)$id;
        $service = $this->dbServiceManager->get($serviceName);
        if ($id) {
            $entity = $service->getByPrimaryKey($id);
            if ($entity) {
                $row = $entity->toArray();
            } else {
                $id = false;
            }
        }
        if (!$id) {
            if (abs($rawId) > 0) {
                return $response->withStatus(404);
            }
            $entity = $service->createEntity();
            $key = $entity->getPrimaryKeyColumn();
            $row = [$key[0] => 'NEW'];
        }
        $params = [$assignTo => $row ?? null, 'affectedEntity' => $entity ?? null];
        if ($extraParamsCallback) {
            $params = array_merge($params, $extraParamsCallback($params));
        }
        $template = null;
        if ($nonAjax = !$this->isAjaxRequest($request)) {
            $template = $nonAjaxTemplate;
            if ($nonAjaxExtraParamsCallback) {
                $params = array_merge($params, $nonAjaxExtraParamsCallback($params));
            }
        }
        return $this->renderTemplate($request, $response, $params, $template, $nonAjax);
    }

    /**
     * Generic method for handling item edit/save actions. Returns an array with
     * two elements: the response, and a boolean indicating whether the user has
     * permission to proceed.
     *
     * @param ServerRequestInterface $request                        Request object
     * @param ResponseInterface      $response                       Response object
     * @param string                 $serviceName                    Service name to load item from
     * @param array                  $assignMap                      Map of POST fields => object properties for saving
     * @param string                 $assignTo                       Variable to assign form data to (for showing form)
     * @param string                 $permission                     Permission to check
     * @param ?string                $nonAjaxShowTemplate            Custom template to use in non-AJAX mode
     * @param ?callable              $nonAjaxShowExtraParamsCallback Callback to apply extra params in non-AJAX mode
     * @param ?callable              $showExtraParamsCallback        Callback to apply extra params unconditionally
     * @param ?callable              $extraSaveProcessingCallback    Callback to perform extra actions during save
     */
    protected function handleGenericItem(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $serviceName,
        array $assignMap,
        string $assignTo,
        string $permission = 'Content_Editor',
        ?string $nonAjaxShowTemplate = null,
        ?callable $nonAjaxShowExtraParamsCallback = null,
        ?callable $showExtraParamsCallback = null,
        ?callable $extraSaveProcessingCallback = null,
    ): ResponseInterface {
        $this->permissionWasGranted = false;
        $redirect = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, $permission);
        if ($redirect) {
            return $redirect;
        }
        $this->permissionWasGranted = true;
        if ($request->getMethod() === 'POST') {
            return $this->saveGenericItem(
                $response,
                $serviceName,
                $assignMap,
                extraProcessingCallback: $extraSaveProcessingCallback
            );
        } elseif ($request->getMethod() === 'DELETE') {
            return $this->deleteGenericItem($response, $serviceName);
        }
        return $this->showGenericItem(
            $request,
            $response,
            $serviceName,
            $assignTo,
            $nonAjaxShowTemplate,
            $nonAjaxShowExtraParamsCallback,
            $showExtraParamsCallback
        );
    }
}
