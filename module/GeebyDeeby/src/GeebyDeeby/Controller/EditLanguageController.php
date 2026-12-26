<?php

/**
 * Edit language controller.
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

use GeebyDeeby\Db\Service\LanguageService;

/**
 * Edit language controller.
 *
 * @category GeebyDeeby
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EditLanguageController extends AbstractBase
{
    /**
     * Display a list of languages.
     *
     * @return mixed
     */
    public function listAction()
    {
        return $this->getGenericList(
            LanguageService::class,
            'languages',
            'geeby-deeby/edit-language/render-languages'
        );
    }

    /**
     * Operate on a single language.
     *
     * @return mixed
     */
    public function indexAction()
    {
        $assignMap = ['language' => 'setLanguageName'];
        [$response] = $this->handleGenericItem(LanguageService::class, $assignMap, 'language');
        return $response;
    }
}
