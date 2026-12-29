<?php

/**
 * Edit edition full text action.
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

namespace GeebyDeeby\Action\EditEdition;

use Exception;
use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\ActionHelper\RedirectHelper;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\EditionsFullTextAttributeService;
use GeebyDeeby\Db\Service\EditionsFullTextAttributesValueService;
use GeebyDeeby\Db\Service\EditionsFullTextService;
use GeebyDeeby\Db\Service\FullTextSourceService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function in_array;

/**
 * Edit edition full text action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class FullTextAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service manager
     * @param ?UserEntityInterface $user             Current logged-in user (or null if none)
     */
    public function __construct(
        protected PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $user
    ) {
    }

    /**
     * Save attributes for the current full text item.
     *
     * @param int   $rowId   Full text sequence ID
     * @param array $attribs Attribute values
     *
     * @return void
     */
    protected function saveFullTextAttributes($rowId, $attribs)
    {
        $service = $this->dbServiceManager->get(EditionsFullTextAttributesValueService::class);
        // Delete old values:
        $service->deleteByEditionFullText($rowId);
        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setEditionFullText($rowId)
                    ->setAttribute($id)
                    ->setValue($val);
                $service->persistEntity($entity);
            }
        }
    }

    /**
     * Support method for fulltextAction().
     *
     * @param ServerRequestInterface $request  Request object
     * @param ResponseInterface      $response Response object
     */
    protected function modifyFullText(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $rowId = $this->getRouteParam('extra');
        $service = $this->dbServiceManager->get(EditionsFullTextService::class);
        $entity = $service->getByPrimaryKey($rowId);
        if ($request->getMethod() === 'POST') {
            $entity->setFullTextSource($this->getPostParam('source_id'))
                ->setUrl(trim($this->getPostParam('url')));
            if (!$entity->getUrl()) {
                return $this->jsonDie($response, 'URL must not be empty.');
            }
            $service->persistEntity($entity);
            if ($attribs = $this->getPostParam('attribs')) {
                $this->saveFullTextAttributes($rowId, $attribs);
            }
            return $this->jsonReportSuccess($response);
        }
        $params = [
            'fullTextSources' => $this->dbServiceManager->get(FullTextSourceService::class)->getList(),
            'row' => $entity->toArray(),
            'attributes' => $this->dbServiceManager->get(EditionsFullTextAttributeService::class)->getList(),
        ];
        $attributeValues = [];
        $values = $this->dbServiceManager->get(EditionsFullTextAttributesValueService::class)
            ->getAttributesForFullTextIDs($rowId);
        foreach ($values as $current) {
            $attributeValues[$current['Editions_Full_Text_Attribute_ID']]
                = $current['Editions_Full_Text_Attribute_Value'];
        }
        $params['attributeValues'] = $attributeValues;
        return $this->renderTemplate(
            $request,
            $response,
            $params,
            'geeby-deeby/editedition/modify-full-text',
            // If this is an AJAX request, render the core list only, not the framing layout and buttons.
            !$this->isAjaxRequest($request)
        );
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
        // Only content editors are allowed to do this....
        $newResponse = $this->getHelper(RedirectHelper::class)
            ->checkPermission($request, $response, $this->user, 'Content_Editor');
        if ($newResponse) {
            return $newResponse;
        }
        // Modify the full text if it's a GET/POST and has an extra set.
        if (
            in_array($request->getMethod(), ['GET', 'POST'])
            && null !== $this->getRouteParam('extra')
            && 'NEW' !== $this->getRouteParam('extra')
        ) {
            return $this->modifyFullText($request, $response);
        }

        $service = $this->dbServiceManager->get(EditionsFullTextService::class);
        if ($request->getMethod() === 'POST') {
            $entity = $service->createEntity()
                ->setFullTextSource($this->getPostParam('source_id'))
                ->setEdition($this->getRouteParam('id'))
                ->setUrl(trim($this->getPostParam('url')));
            if (!$entity->getUrl()) {
                return $this->jsonDie($response, 'URL must not be empty.');
            }
            $service->persistEntity($entity);
            return $this->jsonReportSuccess($response);
        } elseif ($request->getMethod() === 'DELETE') {
            $delete = $this->getRouteParam('extra');
            try {
                $service->deleteEntity($service->getByPrimaryKey($delete));
            } catch (Exception $e) {
                return $this->jsonDie($response, $e->getMessage());
            }
            return $this->jsonReportSuccess($response);
        }
        // Default behavior: display list:
        $primary = $this->getRouteParam('id');
        return $this->renderTemplate(
            $request,
            $response,
            ['fullText' => $service->getFullTextForEdition($primary)],
            'geeby-deeby/editedition/fulltext-list.phtml',
            false
        );
    }
}
