<?php

/**
 * Edit tag entity action.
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

namespace GeebyDeeby\Action\EditTag;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Entity\TagEntityInterface;
use GeebyDeeby\Db\Entity\UserEntityInterface;
use GeebyDeeby\Db\Service\ItemsTagService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\PredicateService;
use GeebyDeeby\Db\Service\TagsAttributeService;
use GeebyDeeby\Db\Service\TagsAttributesValueService;
use GeebyDeeby\Db\Service\TagService;
use GeebyDeeby\Db\Service\TagsRelationshipService;
use GeebyDeeby\Db\Service\TagsRelationshipsValueService;
use GeebyDeeby\Db\Service\TagsUriService;
use GeebyDeeby\Db\Service\TagTypeService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit tag entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class IndexAction extends AbstractEditEntityAction
{
    /**
     * Constructor.
     *
     * @param PluginManager        $dbServiceManager Database service plugin manager
     * @param ?UserEntityInterface $user             Current logged-in user (if any)
     * @param Articles             $articlesHelper   Articles helper
     */
    public function __construct(
        PluginManager $dbServiceManager,
        #[Autowire(container: \GeebyDeeby\Application\CurrentContext::class, service: 'CurrentUser')]
        ?UserEntityInterface $user,
        protected Articles $articlesHelper
    ) {
        parent::__construct($dbServiceManager, $user);
    }

    /**
     * Save attributes for the current tag.
     *
     * @param int   $tagId   Tag ID
     * @param array $attribs Attribute values
     */
    protected function saveAttributes(int $tagId, array $attribs): void
    {
        $service = $this->dbServiceManager->get(TagsAttributesValueService::class);
        // Delete old values:
        $service->deleteByTag($tagId);
        // Save new values:
        foreach ($attribs as $id => $val) {
            if (!empty($val)) {
                $entity = $service->createEntity()
                    ->setTag($tagId)
                    ->setAttribute((int)$id)
                    ->setValue($val);
                $service->persistEntity($entity);
            }
        }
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
        $assignMap = [
            'tag' => 'setTag',
            'type_id' => 'setTagType',
        ];
        return $this->handleGenericItem(
            $request,
            $response,
            TagService::class,
            $assignMap,
            'tag',
            nonAjaxShowTemplate: 'geeby-deeby/edittag/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $existingParams): array {
                $params = [
                    'predicates' => $this->dbServiceManager->get(PredicateService::class)->getList(),
                    'relationships' => $this->dbServiceManager->get(TagsRelationshipService::class)->getOptionList(),
                ];
                if ($tag = $existingParams['affectedEntity'] ?? null) {
                    if ($tagId = $tag->getId()) {
                        $params['uris'] = $this->dbServiceManager->get(TagsUriService::class)->getURIsForTag($tagId);
                        $params['items'] = $this->dbServiceManager->get(ItemsTagService::class)
                            ->getItemsForTag($tagId);
                        $params['relationshipsValues'] = $this->dbServiceManager
                            ->get(TagsRelationshipsValueService::class)->getRelationshipsForTag($tagId);
                    }
                }
                return $params;
            },
            showExtraParamsCallback: function (array $params): array {
                $extraParams = [
                    'tagTypes' => $this->dbServiceManager->get(TagTypeService::class)->getList(),
                ];
                // Add attribute details if we have an Tag_ID.
                if ($tagId = $params['affectedEntity']?->getId()) {
                    $extraParams['attributes']
                        = $this->dbServiceManager->get(TagsAttributeService::class)->getList();
                    $attributeValues = [];
                    $values = $this->dbServiceManager->get(TagsAttributesValueService::class)
                        ->getAttributesForTag($tagId);
                    foreach ($values as $current) {
                        $attributeValues[$current['Tags_Attribute_ID']] = $current['Tags_Attribute_Value'];
                    }
                    $extraParams['attributeValues'] = $attributeValues;
                }
                return $extraParams;
            },
            extraSaveProcessingCallback: function (TagEntityInterface $entity): void {
                if (!($tagId = $entity->getId())) {
                    // If this is a new entity, we may need to persist it so it has an ID for us to use:
                    $this->dbServiceManager->get(TagService::class)->persistEntity($entity);
                    if (!($tagId = $entity->getId())) {
                        throw new \Exception('Unexpected missing tag ID');
                    }
                }
                if ($attribs = $this->getPostParam('attribs')) {
                    $this->saveAttributes($entity->getId(), $attribs);
                }
            }
        );
    }
}
