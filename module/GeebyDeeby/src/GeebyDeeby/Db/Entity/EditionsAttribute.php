<?php

/**
 * Edition attribute entity model.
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
 * Edition attribute entity model.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
#[ORM\Table(name: 'Editions_Attributes')]
#[ORM\Entity]
class EditionsAttribute extends AbstractEntity implements EditionsAttributeEntityInterface
{
    /**
     * Unique ID.
     */
    #[ORM\Column(name: 'Editions_Attribute_ID', type: 'bigint', nullable: false, options: ['unsigned' => true])]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    protected int $id;

    /**
     * Attribute name.
     */
    #[ORM\Column(name: 'Editions_Attribute_Name', type: 'string', length: 255, nullable: false)]
    protected string $attributeName;

    /**
     * RDF property.
     */
    #[ORM\Column(name: 'Editions_Attribute_RDF_Property', type: 'string', length: 255, nullable: true)]
    protected ?string $rdfProperty;

    /**
     * Is HTML allowed?
     */
    #[ORM\Column(name: 'Allow_HTML', type: 'boolean', nullable: false, options: ['default' => false])]
    protected bool $allowHtml = false;

    /**
     * Should this value be copied to clones?
     */
    #[ORM\Column(name: 'Copy_To_Clone', type: 'boolean', nullable: false, options: ['default' => false])]
    protected bool $copyToClone = false;

    /**
     * Display priority.
     */
    #[ORM\Column(name: 'Display_Priority', type: 'integer', nullable: false, options: ['default' => 0])]
    protected int $displayPriority = 0;

    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int
    {
        return $this->id ?? null;
    }

    /**
     * Get the name of the attribute.
     */
    public function getAttributeName(): string
    {
        return $this->attributeName;
    }

    /**
     * Set the name of the attribute.
     *
     * @param string $name New name.
     */
    public function setAttributeName(string $name): static
    {
        $this->attributeName = $name;
        return $this;
    }

    /**
     * Get the RDF property (or null if none).
     */
    public function getRdfProperty(): ?string
    {
        return $this->rdfProperty;
    }

    /**
     * Set the RDF property (or null if none).
     *
     * @param ?string $property New RDF property (or null to clear)
     */
    public function setRdfProperty(?string $property): static
    {
        $this->rdfProperty = $property;
        return $this;
    }

    /**
     * Does this attribute allow HTML?
     */
    public function allowsHtml(): bool
    {
        return $this->allowHtml;
    }

    /**
     * Set whether this attribute allows HTML.
     *
     * @param bool $state New state
     */
    public function setAllowsHtml(bool $state): static
    {
        $this->allowHtml = $state;
        return $this;
    }

    /**
     * Get the display priority.
     */
    public function getDisplayPriority(): int
    {
        return $this->displayPriority;
    }

    /**
     * Should this attribute be copied to clones?
     */
    public function copyToClone(): bool
    {
        return $this->copyToClone;
    }

    /**
     * Set whether this attribute should be copied to clones.
     *
     * @param bool $state New state
     */
    public function setCopyToClone(bool $state): static
    {
        $this->copyToClone = $state;
        return $this;
    }

    /**
     * Set the display priority.
     *
     * @param int $priority New display priority
     */
    public function setDisplayPriority(int $priority): static
    {
        $this->displayPriority = $priority;
        return $this;
    }
}
