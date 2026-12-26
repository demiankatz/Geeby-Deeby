<?php

/**
 * Edit tag controller.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012.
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
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Controller;

use GeebyDeeby\Db\Service\ItemsTagService;
use GeebyDeeby\Db\Service\PredicateService;
use GeebyDeeby\Db\Service\TagsAttributeService;
use GeebyDeeby\Db\Service\TagsAttributesValueService;
use GeebyDeeby\Db\Service\TagService;
use GeebyDeeby\Db\Service\TagsRelationshipService;
use GeebyDeeby\Db\Service\TagsRelationshipsValueService;
use GeebyDeeby\Db\Service\TagsUriService;
use GeebyDeeby\Db\Service\TagTypeService;

/**
 * Edit tag controller.
 *
 * @category GeebyDeeby
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditTagController extends AbstractBase
{
    /**
     * Display a list of tags.
     *
     * @return mixed
     */
    public function listAction()
    {
        $view = $this->getGenericList(
            TagService::class,
            'tags',
            'geeby-deeby/edit-tag/render-tags'
        );
        // If this is not an AJAX request, we also want to display types:
        if (!$this->getRequest()->isXmlHttpRequest()) {
            $view->tagTypes = $this->typelistAction()->tagTypes;
        }
        return $view;
    }

    /**
     * Save attributes for the current tag.
     *
     * @param int   $tagId   Tag ID
     * @param array $attribs Attribute values
     *
     * @return void
     */
    protected function saveAttributes($tagId, $attribs)
    {
        $service = $this->getDbService(TagsAttributesValueService::class);
        // Delete old values:
        $service->deleteByTag($tagId);

        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setTag($tagId)
                    ->setAttribute($id)
                    ->setValue($val);
                $service->persistEntity($entity);
            }
        }
    }

    /**
     * Operate on a single tag.
     *
     * @return mixed
     */
    public function indexAction()
    {
        $assignMap = [
            'tag' => 'setTag',
            'type_id' => 'setTagType',
        ];
        [$view, $ok] = $this->handleGenericItem(TagService::class, $assignMap, 'tag');
        if (!$ok) {
            return $view;
        }
        $view->tagTypes = $this->typelistAction()->tagTypes;

        // Get tag ID
        $tagId = $view->affectedEntity?->getId();

        // Special handling for saving attributes:
        if (
            $this->getRequest()->isPost()
            && ($attribs = $this->params()->fromPost('attribs'))
        ) {
            $this->saveAttributes($tagId, $attribs);
        }

        // Add attribute details if we have a Tag_ID.
        if ($tagId) {
            $view->attributes = $this->getDbService(TagsAttributeService::class)->getList();
            $attributeValues = [];
            $values = $this->getDbService(TagsAttributesValueService::class)->getAttributesForTag($tagId);
            foreach ($values as $current) {
                $attributeValues[$current['Tags_Attribute_ID']] = $current['Tags_Attribute_Value'];
            }
            $view->attributeValues = $attributeValues;
        }

        // Add extra fields/controls if outside of a lightbox:
        if (!$this->getRequest()->isXmlHttpRequest()) {
            $view->uris = $this->getDbService(TagsUriService::class)->getURIsForTag($tagId);
            $view->setTemplate('geeby-deeby/edit-tag/edit-full');
            $view->items = $this->getDbService(ItemsTagService::class)->getItemsForTag($tagId);
            $view->predicates = $this->getDbService(PredicateService::class)->getList();
            $view->relationships = $this->getDbService(TagsRelationshipService::class)->getOptionList();
            $view->relationshipsValues = $this->getDbService(TagsRelationshipsValueService::class)
                ->getRelationshipsForTag($tagId);
        }
        return $view;
    }

    /**
     * Display a list of types.
     *
     * @return mixed
     */
    public function typelistAction()
    {
        return $this->getGenericList(
            TagTypeService::class,
            'tagTypes',
            'geeby-deeby/edit-tag/render-types'
        );
    }

    /**
     * Deal with items.
     *
     * @return mixed
     */
    public function itemAction()
    {
        return $this->handleGenericLink(
            ItemsTagService::class,
            'setTag',
            'setItem',
            'items',
            'getItemsForTag',
            'geeby-deeby/edit-tag/item-list.phtml',
            retrieveLinkMethod: 'getByItemAndTag',
            invertRetrieveLinkParams: true
        );
    }

    /**
     * Deal with arbitrary relationships.
     *
     * @return mixed
     */
    public function relationshipAction()
    {
        // The relationship ID may have a leading 'i' indicating an inverse
        // relationship; if we find this, we should handle it here to keep
        // the standard behavior consistent.
        $rid = $this->params()->fromRoute('relationship_id');
        if (substr($rid, 0, 1) === 'i') {
            $linkFrom = 'setObject';
            $linkTo = 'setSubject';
            $rid = substr($rid, 1);
            $invertRetrieve = true;
        } else {
            $linkFrom = 'setSubject';
            $linkTo = 'setObject';
            $invertRetrieve = false;
        }
        $extras = ['setRelationship' => $rid];
        return $this->handleGenericLink(
            TagsRelationshipsValueService::class,
            $linkFrom,
            $linkTo,
            'relationshipsValues',
            'getRelationshipsForTag',
            'geeby-deeby/edit-tag/relationship-list.phtml',
            $extras,
            retrieveLinkMethod: 'getBySubjectAndObjectAndRelationship',
            invertRetrieveLinkParams: $invertRetrieve
        );
    }

    /**
     * Show action -- allows tolerance of URLs where the user has inserted 'edit'
     * into an existing front-end link.
     *
     * @return mixed
     */
    public function showAction()
    {
        return $this->redirect()->toRoute(
            'edit/tag',
            [
                'action' => 'index',
                'id' => $this->params()->fromRoute('id'),
                'extra' => $this->params()->fromRoute('extra'),
            ]
        );
    }

    /**
     * Operate on a single type.
     *
     * @return mixed
     */
    public function typeAction()
    {
        $assignMap = ['tagType' => 'setTagTypeName'];
        [$response] = $this->handleGenericItem(TagTypeService::class, $assignMap, 'tagType');
        return $response;
    }

    /**
     * Deal with URIs.
     *
     * @return mixed
     */
    public function uriAction()
    {
        $extras = ($pid = $this->params()->fromPost('predicate_id')) ? ['setPredicate' => $pid] : [];
        return $this->handleGenericLink(
            TagsUriService::class,
            'setTag',
            'setUri',
            'uris',
            'getURIsForTag',
            'geeby-deeby/edit-tag/uri-list.phtml',
            $extras,
            retrieveLinkMethod: 'getByTagAndUri'
        );
    }
}
