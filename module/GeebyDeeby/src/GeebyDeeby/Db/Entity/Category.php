<?php

/**
 * Category entity model.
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
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace GeebyDeeby\Db\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Category entity model.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
#[ORM\Table(name: 'Categories')]
#[ORM\Entity]
class Category extends AbstractEntity implements CategoryEntityInterface
{
    /**
     * Unique ID.
     */
    #[ORM\Column(name: 'Category_ID', type: 'integer', nullable: false)]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    protected int $id;

    /**
     * Category name.
     */
    #[ORM\Column(name: 'Category', type: 'text', length: 255, nullable: false)]
    protected string $categoryName;

    /**
     * Category description.
     */
    #[ORM\Column(name: 'Description', type: 'text', length: 65535, nullable: true)]
    protected ?string $description;

    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int
    {
        return $this->id ?? null;
    }

    /**
     * Get the name of the category.
     */
    public function getCategoryName(): string
    {
        return $this->categoryName;
    }

    /**
     * Set the name of the category.
     *
     * @param string $name New name.
     */
    public function setCategoryName(string $name): static
    {
        $this->categoryName = $name;
        return $this;
    }

    /**
     * Get a description of the category.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Set the description.
     *
     * @param ?string $description New description
     */
    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }
}
