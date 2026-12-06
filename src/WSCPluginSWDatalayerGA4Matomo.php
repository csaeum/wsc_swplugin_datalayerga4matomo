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

namespace WSC\WSCPluginSWDatalayerGA4Matomo;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ContainerInterface;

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

        $connection = $this->getConnection();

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
        $projectDir = $this->requireContainer()->getParameter('kernel.project_dir');
        if (!is_string($projectDir)) {
            return;
        }

        $logFile = rtrim($projectDir, '/') . '/var/log/wsc-context-snapshot.log';
        if (is_file($logFile)) {
            @unlink($logFile);
        }
    }

    private function requireContainer(): ContainerInterface
    {
        if ($this->container === null) {
            throw new \RuntimeException('The service container is not available.');
        }

        return $this->container;
    }

    private function getConnection(): Connection
    {
        $connection = $this->requireContainer()->get(Connection::class);
        if (!$connection instanceof Connection) {
            throw new \RuntimeException('The database connection is not available.');
        }

        return $connection;
    }

    private function getSystemConfigService(): SystemConfigService
    {
        $service = $this->requireContainer()->get(SystemConfigService::class);
        if (!$service instanceof SystemConfigService) {
            throw new \RuntimeException('The system config service is not available.');
        }

        return $service;
    }
}
