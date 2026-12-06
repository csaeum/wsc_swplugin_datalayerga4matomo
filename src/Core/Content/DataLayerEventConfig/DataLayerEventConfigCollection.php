<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<DataLayerEventConfigEntity>
 *
 * @method void add(DataLayerEventConfigEntity $entity)
 * @method void set(string $key, DataLayerEventConfigEntity $entity)
 * @method DataLayerEventConfigEntity[] getIterator()
 * @method DataLayerEventConfigEntity[] getElements()
 * @method DataLayerEventConfigEntity|null get(string $key)
 * @method DataLayerEventConfigEntity|null first()
 * @method DataLayerEventConfigEntity|null last()
 */
class DataLayerEventConfigCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return DataLayerEventConfigEntity::class;
    }

    public function getByEventName(string $eventName): ?DataLayerEventConfigEntity
    {
        foreach ($this->elements as $element) {
            if ($element->getEventName() === $eventName) {
                return $element;
            }
        }

        return null;
    }
}
