<?php

/**
 * Abstract person entity action.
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

namespace GeebyDeeby\Action\Person;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\EditionsCreditService;
use GeebyDeeby\Db\Service\ItemsCreatorService;
use GeebyDeeby\Db\Service\PeopleBibliographyService;
use GeebyDeeby\Db\Service\PeopleFileService;
use GeebyDeeby\Db\Service\PeopleLinkService;
use GeebyDeeby\Db\Service\PeopleUriService;
use GeebyDeeby\Db\Service\PersonService;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\Db\Service\PseudonymService;
use GeebyDeeby\ServiceManager\Factory\Autowire;

use function is_object;

/**
 * Abstract person entity action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractPersonEntityAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param PluginManager $dbServiceManager Database service manager
     */
    #[Autowire]
    public function __construct(
        protected PluginManager $dbServiceManager
    ) {
        parent::__construct();
    }

    /**
     * Get view template parameters for a person (or return null if not found).
     *
     * @param int    $id         ID of person to load
     * @param string $sort       Sort type
     * @param bool   $personOnly If true, return only person entity, not supplemental details
     */
    protected function getPersonTemplateParams(int $id, string $sort = 'series', bool $personOnly = false): ?array
    {
        $entity = $this->dbServiceManager->get(PersonService::class)->getByPrimaryKey($id);
        if (!is_object($entity)) {
            return null;
        }
        $params = ['person' => $entity->toArray(), 'sort' => $sort];
        if (!$personOnly) {
            $params['citations'] = $this->dbServiceManager->get(ItemsCreatorService::class)
                ->getCitationsForPerson($id, $sort);
            $params['credits'] = $this->dbServiceManager->get(EditionsCreditService::class)
                ->getCreditsForPerson($id, $sort);
            $pseudo = $this->dbServiceManager->get(PseudonymService::class);
            $params['pseudonyms'] = $pseudo->getPseudonyms($id);
            $params['realNames'] = $pseudo->getRealNames($id);
            $params['files'] = $this->dbServiceManager->get(PeopleFileService::class)->getFilesForPerson($id);
            $params['bibliography'] = $this->dbServiceManager->get(PeopleBibliographyService::class)
                ->getItemsDescribingPerson($id);
            $params['links'] = $this->dbServiceManager->get(PeopleLinkService::class)->getLinksForPerson($id);
            $params['uris'] = $this->dbServiceManager->get(PeopleUriService::class)->getURIsForPerson($id);
        }
        return $params;
    }
}
