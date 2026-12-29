<?php

/**
 * Edit file entity action.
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

namespace GeebyDeeby\Action\EditFile;

use GeebyDeeby\Action\AbstractEditEntityAction;
use GeebyDeeby\Db\Service\FileService;
use GeebyDeeby\Db\Service\FileTypeService;
use GeebyDeeby\Db\Service\ItemsFileService;
use GeebyDeeby\Db\Service\PeopleFileService;
use GeebyDeeby\Db\Service\SeriesFileService;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Edit file entity action.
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
     * Perform the action.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    #[Override]
    public function action(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->handleGenericItem(
            $request,
            $response,
            FileService::class,
            [
                'file_name' => 'setFileName',
                'path' => 'setFilePath',
                'desc' => 'setDescription',
                'type_id' => 'setFileType',
            ],
            'file',
            nonAjaxShowTemplate: 'geeby-deeby/editfile/edit-full',
            nonAjaxShowExtraParamsCallback: function (array $params): array {
                $fileId = $params['affectedEntity']->getId();
                return [
                    'itemsFiles' => $this->dbServiceManager->get(ItemsFileService::class)->getItemsForFile($fileId),
                    'peopleFiles' => $this->dbServiceManager->get(PeopleFileService::class)->getPeopleForFile($fileId),
                    'seriesFiles' => $this->dbServiceManager->get(SeriesFileService::class)->getSeriesForFile($fileId),
                ];
            },
            showExtraParamsCallback: function (): array {
                return ['fileTypes' => $this->dbServiceManager->get(FileTypeService::class)->getList()];
            }
        );
    }
}
