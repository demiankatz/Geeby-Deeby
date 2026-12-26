<?php

/**
 * Console command: ingest spreadsheet.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2020.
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
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeebyLocal\Command\Ingest;

use GeebyDeeby\Db\Service\SeriesAltTitleService;
use GeebyDeeby\Db\Service\SeriesService;
use GeebyDeebyLocal\Ingest\DatabaseIngester;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function count;

/**
 * Console command: ingest spreadsheet.
 *
 * @category GeebyDeeby
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
#[AsCommand(
    name: 'ingest/spreadsheet',
    description: 'Ingest metadata from CSV spreadsheet'
)]
class SpreadsheetCommand extends Command
{
    use \GeebyDeebyLocal\Command\SeriesByTitleTrait;

    /**
     * Constructor.
     *
     * @param SeriesService         $series     Series database service
     * @param SeriesAltTitleService $seriesAlts SeriesAltTitles database service
     * @param DatabaseIngester      $ingester   Database ingester
     * @param string|null           $name       The name of the command; passing null
     *                                          means it must be set in configure()
     */
    public function __construct(
        SeriesService $series,
        SeriesAltTitleService $seriesAlts,
        protected DatabaseIngester $ingester,
        $name = null
    ) {
        $this->series = $series;
        $this->seriesAltTitles = $seriesAlts;
        parent::__construct($name);
    }

    /**
     * Configure the command.
     *
     * @return void
     */
    protected function configure()
    {
        $this
            ->setHelp('Loads data from a CSV spreadsheet of metadata.')
            ->addArgument(
                'file',
                InputArgument::REQUIRED,
                'Spreadsheet (CSV) containing metadata'
            );
    }

    /**
     * Map a line from a spreadsheet into a details array.
     *
     * @param array $line Raw input line
     *
     * @return array
     */
    protected function spreadsheetLineToDetails($line)
    {
        [$title, $author, $date, $place, $publisher, $series, $number, $url, $oclc, $tags] = $line;
        $content = compact('title');
        if (!empty($author)) {
            $content['authors'] = [['name' => $author]];
        }
        $details = [
            'contents' => [$content],
            'series' => [$series => $number],
        ];
        if (!empty($url)) {
            $details['url'] = [$url];
        }
        if (!empty($publisher)) {
            $details['publisher'] = ['name' => $publisher, 'place' => $place];
        }
        if (!empty($date)) {
            $details['date'] = $date;
        }
        if (!empty($oclc)) {
            $details['oclc'] = explode('|', $oclc);
        }
        if (!empty($tags)) {
            $parts = explode('|', $tags);
            $details['subjects'] = [];
            foreach ($parts as $part) {
                [$uri, $tag] = explode('=', $part, 2);
                $details['subjects'][$uri] = $tag;
            }
        }
        return $details;
    }

    /**
     * Run the command.
     *
     * @param InputInterface  $input  Input object
     * @param OutputInterface $output Output object
     *
     * @return int 0 for success
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $file = $input->getArgument('file');
        if (!file_exists($file)) {
            $output->writeln("Invalid/missing spreadsheet: $file");
            return 1;
        }
        $this->ingester->setOutputInterface($output);
        $total = $success = 0;
        $handle = fopen($file, 'r');
        $continuePrompt = 'Continue with next item anyway?';
        while ($line = fgetcsv($handle)) {
            if (count($line) < 7) {
                $output->writeln('Short line encountered; breaking out...');
                break;
            }
            if (!isset($line[7])) {
                $line[7] = null;
            }
            $total++;
            $details = $this->spreadsheetLineToDetails($line);
            $series = array_keys($details['series'])[0];
            $seriesObj = $this->getSeriesByTitle($series, $output);
            if (!$seriesObj) {
                $output->writeln("Cannot find series match for $series");
                if ($this->ingester->askQuestion($continuePrompt)) {
                    continue;
                }
                break;
            } elseif (!$this->ingester->ingest($details, $seriesObj)) {
                if ($this->ingester->askQuestion($continuePrompt)) {
                    continue;
                }
                break;
            }
            $output->writeln('---');
            $success++;
        }
        fclose($handle);
        $output->writeln("Successfully processed $success of $total rows.");
        return 0;
    }
}
