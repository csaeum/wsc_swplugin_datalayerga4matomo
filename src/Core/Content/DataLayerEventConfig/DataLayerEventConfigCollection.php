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
