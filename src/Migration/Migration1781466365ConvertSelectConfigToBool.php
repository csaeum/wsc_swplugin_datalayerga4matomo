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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Wandelt die ehemals als single-select gespeicherten Konfigurationswerte in
 * echte Booleans um.
 *
 * Hintergrund: Die Felder wscDataLayerGoogle, wscDataLayerDebug, wscGoogleGTMEnabled
 * und wscGoogleServerSideEnabled waren single-select und speicherten in system_config
 * den String "true"/"false" (`{"_value":"true"}`). Nach dem Umbau auf type="bool"
 * erwartet die Admin-UI einen echten Boolean – der String "false" ist in JavaScript
 * truthy und würde den Switch fälschlich auf AN zeigen.
 *
 * Diese Migration schreibt die betroffenen system_config-Einträge auf JSON-Booleans um.
 * Idempotent: bereits boolesche Werte bleiben unverändert.
 */
class Migration1781466365ConvertSelectConfigToBool extends MigrationStep
{
    private const KEYS = [
        'WSCPluginSWDatalayerGA4Matomo.config.wscDataLayerGoogle',
        'WSCPluginSWDatalayerGA4Matomo.config.wscDataLayerDebug',
        'WSCPluginSWDatalayerGA4Matomo.config.wscGoogleGTMEnabled',
        'WSCPluginSWDatalayerGA4Matomo.config.wscGoogleServerSideEnabled',
    ];

    public function getCreationTimestamp(): int
    {
        return 1781466365;
    }

    public function update(Connection $connection): void
    {
        $placeholders = implode(', ', array_fill(0, count(self::KEYS), '?'));

        // "true"/true -> JSON-Boolean true
        $connection->executeStatement(
            'UPDATE `system_config`
             SET `configuration_value` = \'{"_value":true}\'
             WHERE `configuration_key` IN (' . $placeholders . ')
               AND JSON_UNQUOTE(JSON_EXTRACT(`configuration_value`, \'$._value\')) = \'true\'',
            self::KEYS
        );

        // "false"/false -> JSON-Boolean false
        $connection->executeStatement(
            'UPDATE `system_config`
             SET `configuration_value` = \'{"_value":false}\'
             WHERE `configuration_key` IN (' . $placeholders . ')
               AND JSON_UNQUOTE(JSON_EXTRACT(`configuration_value`, \'$._value\')) = \'false\'',
            self::KEYS
        );
    }

    public function updateDestructive(Connection $connection): void
    {
        // Keine destruktiven Änderungen erforderlich.
    }
}
