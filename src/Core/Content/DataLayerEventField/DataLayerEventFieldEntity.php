<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig\DataLayerEventConfigEntity;

class DataLayerEventFieldEntity extends Entity
{
    use EntityIdTrait;

    protected string $eventConfigId;
    protected ?string $parentId = null;
    protected ?string $afterId = null;
    protected int $childCount = 0;
    protected string $name;
    protected ?string $value = null;
    protected bool $enabled = true;
    protected ?string $description = null;
    protected bool $isDefault = false;
    protected bool $onEvent = false;
    protected ?string $eventName = null;
    protected ?string $hashAlgorithm = null;
    protected ?DataLayerEventConfigEntity $eventConfig = null;
    protected ?DataLayerEventFieldEntity $parent = null;
    protected ?DataLayerEventFieldCollection $children = null;

    public function getEventConfigId(): string
    {
        return $this->eventConfigId;
    }

    public function setEventConfigId(string $eventConfigId): void
    {
        $this->eventConfigId = $eventConfigId;
    }

    public function getParentId(): ?string
    {
        return $this->parentId;
    }

    public function setParentId(?string $parentId): void
    {
        $this->parentId = $parentId;
    }

    public function getAfterId(): ?string
    {
        return $this->afterId;
    }

    public function setAfterId(?string $afterId): void
    {
        $this->afterId = $afterId;
    }

    public function getChildCount(): int
    {
        return $this->childCount;
    }

    public function setChildCount(int $childCount): void
    {
        $this->childCount = $childCount;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): void
    {
        $this->value = $value;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): void
    {
        $this->isDefault = $isDefault;
    }

    public function isOnEvent(): bool
    {
        return $this->onEvent;
    }

    public function setOnEvent(bool $onEvent): void
    {
        $this->onEvent = $onEvent;
    }

    public function getEventName(): ?string
    {
        return $this->eventName;
    }

    public function setEventName(?string $eventName): void
    {
        $this->eventName = $eventName;
    }

    public function getHashAlgorithm(): ?string
    {
        return $this->hashAlgorithm;
    }

    public function setHashAlgorithm(?string $hashAlgorithm): void
    {
        $this->hashAlgorithm = $hashAlgorithm;
    }

    public function getEventConfig(): ?DataLayerEventConfigEntity
    {
        return $this->eventConfig;
    }

    public function setEventConfig(?DataLayerEventConfigEntity $eventConfig): void
    {
        $this->eventConfig = $eventConfig;
    }

    public function getParent(): ?DataLayerEventFieldEntity
    {
        return $this->parent;
    }

    public function setParent(?DataLayerEventFieldEntity $parent): void
    {
        $this->parent = $parent;
    }

    public function getChildren(): ?DataLayerEventFieldCollection
    {
        return $this->children;
    }

    public function setChildren(?DataLayerEventFieldCollection $children): void
    {
        $this->children = $children;
    }
}
