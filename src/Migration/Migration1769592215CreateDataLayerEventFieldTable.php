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
 * Erstellt die Tabelle für hierarchische DataLayer-Felder pro Event
 */
class Migration1769592215CreateDataLayerEventFieldTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1769592215;
    }

    public function update(Connection $connection): void
    {
        $tableExists = $connection->fetchOne(
            "SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            AND table_name = 'wsc_datalayer_event_field'"
        );

        if ($tableExists) {
            return;
        }

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_datalayer_event_field` (
                `id` BINARY(16) NOT NULL,
                `event_config_id` BINARY(16) NOT NULL,
                `parent_id` BINARY(16) NULL,
                `after_id` BINARY(16) NULL,
                `child_count` INT(11) NOT NULL DEFAULT 0,
                `name` VARCHAR(255) NOT NULL,
                `value` LONGTEXT NULL,
                `enabled` TINYINT(1) NOT NULL DEFAULT 1,
                `description` LONGTEXT NULL,
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `on_event` TINYINT(1) NOT NULL DEFAULT 0,
                `event_name` VARCHAR(255) NULL,
                `hash_algorithm` VARCHAR(10) NULL DEFAULT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                KEY `fk.wsc_datalayer_event_field.event_config_id` (`event_config_id`),
                KEY `fk.wsc_datalayer_event_field.parent_id` (`parent_id`),
                CONSTRAINT `fk.wsc_datalayer_event_field.event_config_id`
                    FOREIGN KEY (`event_config_id`)
                    REFERENCES `wsc_datalayer_event_config` (`id`)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE,
                CONSTRAINT `fk.wsc_datalayer_event_field.parent_id`
                    FOREIGN KEY (`parent_id`)
                    REFERENCES `wsc_datalayer_event_field` (`id`)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
