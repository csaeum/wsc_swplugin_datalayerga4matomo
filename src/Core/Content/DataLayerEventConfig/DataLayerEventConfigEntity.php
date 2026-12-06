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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField\DataLayerEventFieldCollection;

class DataLayerEventConfigEntity extends Entity
{
    use EntityIdTrait;

    protected string $eventType;
    protected string $eventName;
    protected ?string $customEventName = null;
    protected ?string $description = null;
    protected ?string $triggerType = null;
    protected ?string $triggerRoute = null;
    protected bool $active = true;
    protected ?array $fieldMappings = null;
    protected ?array $additionalFields = null;
    protected ?array $excludedFields = null;
    protected ?int $position = 0;
    protected ?DataLayerEventFieldCollection $fields = null;

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): void
    {
        $this->eventType = $eventType;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function setEventName(string $eventName): void
    {
        $this->eventName = $eventName;
    }

    public function getCustomEventName(): ?string
    {
        return $this->customEventName;
    }

    public function setCustomEventName(?string $customEventName): void
    {
        $this->customEventName = $customEventName;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getTriggerType(): ?string
    {
        return $this->triggerType;
    }

    public function setTriggerType(?string $triggerType): void
    {
        $this->triggerType = $triggerType;
    }

    public function getTriggerRoute(): ?string
    {
        return $this->triggerRoute;
    }

    public function setTriggerRoute(?string $triggerRoute): void
    {
        $this->triggerRoute = $triggerRoute;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getFieldMappings(): ?array
    {
        return $this->fieldMappings;
    }

    public function setFieldMappings(?array $fieldMappings): void
    {
        $this->fieldMappings = $fieldMappings;
    }

    public function getAdditionalFields(): ?array
    {
        return $this->additionalFields;
    }

    public function setAdditionalFields(?array $additionalFields): void
    {
        $this->additionalFields = $additionalFields;
    }

    public function getExcludedFields(): ?array
    {
        return $this->excludedFields;
    }

    public function setExcludedFields(?array $excludedFields): void
    {
        $this->excludedFields = $excludedFields;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): void
    {
        $this->position = $position;
    }

    public function getEffectiveEventName(): string
    {
        return $this->customEventName ?: $this->eventName;
    }

    public function getFields(): ?DataLayerEventFieldCollection
    {
        return $this->fields;
    }

    public function setFields(?DataLayerEventFieldCollection $fields): void
    {
        $this->fields = $fields;
    }
}
