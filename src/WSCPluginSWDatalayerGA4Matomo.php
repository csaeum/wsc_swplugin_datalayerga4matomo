<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class WSCPluginSWDatalayerGA4Matomo extends Plugin
{
    /**
     * Saubere Deinstallation: Bei keepUserData=false werden alle vom Plugin
     * angelegten Daten entfernt – Tabellen, Plugin-Konfiguration und das
     * Debug-Snapshot-Log. Mit "Benutzerdaten behalten" bleibt alles erhalten.
     */
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container->get(Connection::class);

        $this->dropTables($connection);
        $this->removeSystemConfig($connection);
        $this->removeSnapshotLog();
    }

    private function dropTables(Connection $connection): void
    {
        // Wichtig: Reihenfolge wegen Foreign Keys – erst Child, dann Parent.
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_datalayer_event_field`');
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_datalayer_event_config`');
    }

    private function removeSystemConfig(Connection $connection): void
    {
        $connection->executeStatement(
            'DELETE FROM `system_config` WHERE `configuration_key` LIKE :key',
            ['key' => 'WSCPluginSWDatalayerGA4Matomo.config.%']
        );
    }

    private function removeSnapshotLog(): void
    {
        $projectDir = $this->container->getParameter('kernel.project_dir');
        if (!is_string($projectDir)) {
            return;
        }

        $logFile = rtrim($projectDir, '/') . '/var/log/wsc-context-snapshot.log';
        if (is_file($logFile)) {
            @unlink($logFile);
        }
    }
}
