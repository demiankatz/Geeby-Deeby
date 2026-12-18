<?php

/**
 * Class to load NIU thumbnails into the database.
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
 * @package  Ingest
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeebyLocal\Ingest\ImageIngester;

use GeebyDeebyLocal\Ingest\SolrHarvester;

/**
 * Class to load NIU thumbnails into the database.
 *
 * @category GeebyDeeby
 * @package  Ingest
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class NIU extends AbstractThumbIngestor
{
    /**
     * Domain for full text links
     *
     * @var string
     */
    protected $domain = 'niu.edu';

    /**
     * Full text source ID for this provider
     *
     * @var int
     */
    protected $fullTextSource = self::FULLTEXT_SOURCE_NIU;

    /**
     * Note ID to associate with images from this source.
     *
     * @var int
     */
    protected $noteID = 102;

    /**
     * PID prefix
     *
     * @var string
     */
    protected $pidPrefix = 'dimenovels';

    /**
     * Constructor
     *
     * @param \GeebyDeeby\Db\Service\PluginManager $services Database service manager
     * @param SolrHarvester                        $solr     Solr harvester
     */
    public function __construct($services, protected SolrHarvester $solr)
    {
        parent::__construct($services);
    }

    /**
     * Load missing images.
     *
     * @return void
     */
    public function ingestImages()
    {
        // Wire up output before proceeding...
        $this->solr->setOutputInterface($this->outputInterface);
        parent::ingestImages();
    }

    /**
     * Given an NIU URI, extract a IIIF manifest URL.
     *
     * @param string $uri NIU URI
     *
     * @return string
     */
    protected function getManifestFromUri(string $uri): string
    {
        $html = file_get_contents($uri);
        if (!preg_match('/data-history-node-id="(\d+)"/', $html, $matches)) {
            throw new \Exception("Cannot find manifest in $uri");
        }
        return "https://dimenovels.lib.niu.edu/node/{$matches[1]}/manifest";
    }

    /**
     * Convert a full-text link to an image URI.
     *
     * @param string $uri Full text link
     *
     * @return string
     */
    protected function getIIIFURI($uri)
    {
        $manifest = json_decode(file_get_contents($this->getManifestFromUri($uri)));
        $image = $manifest->sequences[0]->canvases[0]->images[0]
            ->resource->service->{'@id'} ?? null;
        if (null === $image) {
            throw new \Exception(
                'Problem finding IIIF source for ' . $uri
            );
        }
        return $image;
    }
}
