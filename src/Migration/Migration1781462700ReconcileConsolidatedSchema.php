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
 * Gleicht das Schema von Bestandsinstallationen mit dem konsolidierten Stand ab.
 *
 * Hintergrund: Beim Konsolidieren der Migrationen (11 -> 3) wurden mehrere
 * eigenständige ALTER-Migrationen gelöscht und ihr Schema in die CREATE-Migrationen
 * gefaltet. Bestandsinstallationen, die die alten Einzel-Migrationen nur teilweise
 * ausgeführt hatten, fehlen dadurch dauerhaft Spalten – z. B. läuft jeder
 * Storefront-Aufruf in `Unknown column 'trigger_type'`.
 *
 * Diese Migration holt alle nachträglich eingeführten (durchweg nullbaren) Spalten
 * idempotent nach. Bei Neuinstallationen, die sie bereits über die CREATE-Migration
 * besitzen, ist sie ein No-Op.
 */
class Migration1781462700ReconcileConsolidatedSchema extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1781462700;
    }

    public function update(Connection $connection): void
    {
        // event_config: Trigger-Spalten (ehemals Migration 1769592233)
        if (!$this->columnExists($connection, 'wsc_datalayer_event_config', 'trigger_type')) {
            $connection->executeStatement(
                'ALTER TABLE `wsc_datalayer_event_config`
                 ADD COLUMN `trigger_type` VARCHAR(50) NULL DEFAULT NULL AFTER `description`'
            );
        }

        if (!$this->columnExists($connection, 'wsc_datalayer_event_config', 'trigger_route')) {
            $connection->executeStatement(
                'ALTER TABLE `wsc_datalayer_event_config`
                 ADD COLUMN `trigger_route` VARCHAR(255) NULL DEFAULT NULL AFTER `trigger_type`'
            );
        }

        // event_field: Hash-Algorithmus (ehemals Migration 1769592230)
        if (!$this->columnExists($connection, 'wsc_datalayer_event_field', 'hash_algorithm')) {
            $connection->executeStatement(
                'ALTER TABLE `wsc_datalayer_event_field`
                 ADD COLUMN `hash_algorithm` VARCHAR(10) NULL DEFAULT NULL AFTER `event_name`'
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
        // Keine destruktiven Änderungen erforderlich.
    }
}
