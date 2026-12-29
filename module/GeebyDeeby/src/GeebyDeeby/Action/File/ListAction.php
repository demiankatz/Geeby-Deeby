<?php

/**
 * File list action.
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

namespace GeebyDeeby\Action\File;

use GeebyDeeby\Action\AbstractTemplateRenderingAction;
use GeebyDeeby\Db\Service\FileService;
use GeebyDeeby\ServiceManager\Factory\Autowire;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * File list action.
 *
 * @category GeebyDeeby
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class ListAction extends AbstractTemplateRenderingAction
{
    /**
     * Constructor.
     *
     * @param array       $groups      File grouping configuration
     * @param FileService $fileService File database service
     */
    public function __construct(
        #[Autowire(service: 'Config', path: 'geeby-deeby/file_groups', default: [])]
        protected array $groups,
        #[Autowire(container: \GeebyDeeby\Db\Service\PluginManager::class)]
        protected FileService $fileService
    ) {
        parent::__construct();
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
        // Initialize values:
        $files = $excludes = [];

        // Build custom groups:
        foreach ($this->groups as $name => $includes) {
            $files[$name] = $this->fileService->getFilesByType($includes);
            if (count($files[$name]) === 0) {
                unset($files[$name]);
            }
            $excludes = array_merge($includes, $excludes);
        }

        // Build standard groups:
        $list = $this->fileService->getFilesByType(null, empty($excludes) ? null : $excludes);
        foreach ($list as $current) {
            if (!isset($files[$current['File_Type']])) {
                $files[$current['File_Type']] = [];
            }
            $files[$current['File_Type']][] = $current;
        }

        // Sort by array key:
        ksort($files);

        // Send back the details:
        return $this->renderTemplate($request, $response, ['files' => $files]);
    }
}
