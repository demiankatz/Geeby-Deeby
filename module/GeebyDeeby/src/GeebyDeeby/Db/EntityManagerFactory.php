<?php

/**
 * Entity manager factory.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2019.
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
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */

namespace GeebyDeeby\Db;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Proxy\ProxyFactory;
use Oro\ORM\Query\AST\Functions\String\GroupConcat;
use Psr\Container\ContainerInterface;

/**
 * Entity manager factory.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://github.com/demiankatz/Geeby-Deeby Main Site
 */
class EntityManagerFactory implements \Laminas\ServiceManager\Factory\FactoryInterface
{
    /**
     * Create service.
     *
     * @param ContainerInterface $container Service manager
     * @param string             $name      Requested service name
     * @param ?array             $options   Extra options
     *
     * @return mixed
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    public function __invoke(
        ContainerInterface $container,
        $name,
        ?array $options = null
    ) {
        $paths = [__DIR__ . '/Entity'];
        $isDevMode = false;
        $config = $container->get('Config');
        $dbParams = [
            'driver' => 'pdo_mysql',
            'charset' => 'utf8mb4',
            'host' => $config['geeby-deeby']['dbHost'],
            'user' => $config['geeby-deeby']['dbUser'],
            'password' => $config['geeby-deeby']['dbPass'],
            'dbname' => $config['geeby-deeby']['dbName'],
        ];
        $doctrineConfig = ORMSetup::createAttributeMetadataConfiguration($paths, $isDevMode);
        $doctrineConfig->addCustomStringFunction('group_concat', GroupConcat::class);
        $doctrineConfig->setProxyDir(realpath(__DIR__ . '/../../../../../data/cache'));
        $proxyMode = ($config['geeby-deeby']['dbAlwaysRegenerateProxies'] ?? false)
            ? ProxyFactory::AUTOGENERATE_ALWAYS : ProxyFactory::AUTOGENERATE_FILE_NOT_EXISTS_OR_CHANGED;
        $doctrineConfig->setAutoGenerateProxyClasses($proxyMode);
        $connection = DriverManager::getConnection($dbParams, $doctrineConfig);
        return new EntityManager($connection, $doctrineConfig);
    }
}
