<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<DataLayerEventFieldEntity>
 *
 * @method void                              add(DataLayerEventFieldEntity $entity)
 * @method void                              set(string $key, DataLayerEventFieldEntity $entity)
 * @method DataLayerEventFieldEntity[]       getIterator()
 * @method DataLayerEventFieldEntity[]       getElements()
 * @method DataLayerEventFieldEntity|null    get(string $key)
 * @method DataLayerEventFieldEntity|null    first()
 * @method DataLayerEventFieldEntity|null    last()
 */
class DataLayerEventFieldCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return DataLayerEventFieldEntity::class;
    }
}
