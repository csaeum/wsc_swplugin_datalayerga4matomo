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

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventConfig\DataLayerEventConfigDefinition;

class DataLayerEventFieldDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_datalayer_event_field';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return DataLayerEventFieldEntity::class;
    }

    public function getCollectionClass(): string
    {
        return DataLayerEventFieldCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),
            (new FkField('event_config_id', 'eventConfigId', DataLayerEventConfigDefinition::class))->addFlags(new Required(), new ApiAware()),
            (new FkField('parent_id', 'parentId', self::class))->addFlags(new ApiAware()),
            (new FkField('after_id', 'afterId', self::class))->addFlags(new ApiAware()),
            (new IntField('child_count', 'childCount'))->addFlags(new ApiAware()),
            (new StringField('name', 'name'))->addFlags(new Required(), new ApiAware()),
            (new LongTextField('value', 'value'))->addFlags(new ApiAware()),
            (new BoolField('enabled', 'enabled'))->addFlags(new ApiAware()),
            (new LongTextField('description', 'description'))->addFlags(new ApiAware()),
            (new BoolField('is_default', 'isDefault'))->addFlags(new ApiAware()),
            (new BoolField('on_event', 'onEvent'))->addFlags(new ApiAware()),
            (new StringField('event_name', 'eventName'))->addFlags(new ApiAware()),
            (new StringField('hash_algorithm', 'hashAlgorithm'))->addFlags(new ApiAware()),

            // Associations
            new ManyToOneAssociationField('eventConfig', 'event_config_id', DataLayerEventConfigDefinition::class, 'id', false),
            new ManyToOneAssociationField('parent', 'parent_id', self::class, 'id', false),
            new OneToManyAssociationField('children', self::class, 'parent_id', 'id'),
        ]);
    }
}
