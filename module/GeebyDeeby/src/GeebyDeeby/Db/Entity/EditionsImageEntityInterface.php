<?php

/**
 * Interface for edition image entity models.
 *
 * PHP version 8
 *
 * Copyright (C) Demian Katz 2025.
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

/**
 * Interface for edition image entity models.
 *
 * @category GeebyDeeby
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface EditionsImageEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get associated edition.
     */
    public function getEdition(): EditionEntityInterface;

    /**
     * Set associated edition.
     *
     * @param int|EditionEntityInterface $edition Associated edition entity or ID
     */
    public function setEdition(int|EditionEntityInterface $edition): static;

    /**
     * Get image path.
     */
    public function getImagePath(): ?string;

    /**
     * Set image path.
     *
     * @param ?string $path New path
     */
    public function setImagePath(?string $path): static;

    /**
     * Get thumb path.
     */
    public function getThumbPath(): ?string;

    /**
     * Set thumb path.
     *
     * @param ?string $path New path
     */
    public function setThumbPath(?string $path): static;

    /**
     * Get IIIF URI.
     */
    public function getIiifUri(): ?string;

    /**
     * Set IIIF URI.
     *
     * @param ?string $uri New URI
     */
    public function setIiifUri(?string $uri): static;

    /**
     * Get position in credits.
     */
    public function getPosition(): ?int;

    /**
     * Set position in credits.
     *
     * @param ?int $position Position in credits
     */
    public function setPosition(?int $position): static;

    /**
     * Get associated note (if any).
     */
    public function getNote(): ?NoteEntityInterface;

    /**
     * Set associated note (if any).
     *
     * @param int|NoteEntityInterface|null $note Associated note entity or ID (null for none)
     */
    public function setNote(int|NoteEntityInterface|null $note): static;
}
