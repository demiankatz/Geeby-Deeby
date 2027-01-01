<?php

/**
 * Abstract search action.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2012-2026.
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

namespace GeebyDeeby\Action\Search;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Articles;
use GeebyDeeby\Db\Service\PluginManager;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use GeebyDeeby\View\GlobalsContainer;

/**
 * Abstract search action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
abstract class AbstractSearchAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param GlobalsContainer $globals          Globals container
     * @param PluginManager    $dbServiceManager Database service manager
     * @param Articles         $articlesHelper   Articles helper
     */
    #[Autowire]
    public function __construct(
        protected GlobalsContainer $globals,
        protected PluginManager $dbServiceManager,
        protected Articles $articlesHelper
    ) {
        parent::__construct();
    }

    /**
     * Tokenize a search query.
     *
     * @param string $q Query to tokenize
     */
    protected function tokenize(string $q): array
    {
        $q = preg_replace('/\s+/', ' ', $q);
        return explode(' ', $q);
    }
}
