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

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use WSC\WSCPluginSWDatalayerGA4Matomo\Core\Content\DataLayerEventField\DataLayerEventFieldDefinition;

class DataLayerEventConfigDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_datalayer_event_config';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return DataLayerEventConfigEntity::class;
    }

    public function getCollectionClass(): string
    {
        return DataLayerEventConfigCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey(), new ApiAware()),

            // Event Identifikation
            (new StringField('event_type', 'eventType'))->addFlags(new Required(), new ApiAware()),
            (new StringField('event_name', 'eventName'))->addFlags(new Required(), new ApiAware()),
            (new StringField('custom_event_name', 'customEventName'))->addFlags(new ApiAware()),
            (new LongTextField('description', 'description'))->addFlags(new ApiAware()),
            (new StringField('trigger_type', 'triggerType'))->addFlags(new ApiAware()),
            (new StringField('trigger_route', 'triggerRoute'))->addFlags(new ApiAware()),

            // Aktivierung
            (new BoolField('active', 'active'))->addFlags(new ApiAware()),
            // Feld-Konfiguration (JSON)
            (new JsonField('field_mappings', 'fieldMappings'))->addFlags(new ApiAware()),
            (new JsonField('additional_fields', 'additionalFields'))->addFlags(new ApiAware()),
            (new JsonField('excluded_fields', 'excludedFields'))->addFlags(new ApiAware()),

            // Sortierung
            (new IntField('position', 'position'))->addFlags(new ApiAware()),

            // Associations
            new OneToManyAssociationField('fields', DataLayerEventFieldDefinition::class, 'event_config_id', 'id'),
        ]);
    }
}
