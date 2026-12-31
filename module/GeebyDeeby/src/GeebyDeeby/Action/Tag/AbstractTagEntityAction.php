<?php

/**
 * Abstract tag entity action.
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

namespace GeebyDeeby\Action\Tag;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\ItemsTagService;
use GeebyDeeby\Db\Service\TagsAttributesValueService;
use GeebyDeeby\Db\Service\TagService;
use GeebyDeeby\Db\Service\TagsRelationshipsValueService;
use GeebyDeeby\Db\Service\TagsUriService;
use GeebyDeeby\ServiceManager\Factory\Autowire;

use function is_object;

/**
 * Abstract tag entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractTagEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param TagService                    $tagService           Tag database service
     * @param ItemsTagService               $itemsTagService      Items tag database service
     * @param TagsUriService                $tagsUriService       Tags URI database service
     * @param TagsAttributesValueService    $attributesService    Tags attributes database service
     * @param TagsRelationshipsValueService $relationshipsService Tags relationships database service
     */
    public function __construct(
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected TagService $tagService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected ItemsTagService $itemsTagService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected TagsUriService $tagsUriService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected TagsAttributesValueService $attributesService,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected TagsRelationshipsValueService $relationshipsService
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a tag (or return null if not found).
     *
     * @param array $extras Extra parameters to send to view model
     */
    protected function getTagTemplateParams(array $extras = []): ?array
    {
        $id = $this->getRouteParam('id');
        $entity = (null === $id) ? null : $this->tagService->getByPrimaryKey((int)$id);
        if (!is_object($entity)) {
            return null;
        }
        $params = $extras + ['tag' => $entity->toArray()];
        $params['items'] = $this->itemsTagService->getItemsForTag($id, $extras['sort'] ?? 'series');
        $params['uris'] = $this->tagsUriService->getURIsForTag($id);
        $params['tagAttributes'] = $this->attributesService->getAttributesForTag($id);
        $params['relationshipsValues'] = $this->relationshipsService->getRelationshipsForTag($id);
        return $params;
    }
}
