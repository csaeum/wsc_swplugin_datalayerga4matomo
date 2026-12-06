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
