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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;

class TagManagerService
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    public function __construct(
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function isEnabled(?string $salesChannelId = null): bool
    {
        return $this->getConfigBool('wscDataLayerGoogle', $salesChannelId);
    }

    public function isGTMEnabled(?string $salesChannelId = null): bool
    {
        if (!$this->isEnabled($salesChannelId)) {
            return false;
        }

        return $this->getConfigBool('wscGoogleGTMEnabled', $salesChannelId);
    }

    public function getGTMContainerId(?string $salesChannelId = null): ?string
    {
        $containerId = $this->systemConfigService->getString(self::CONFIG_PREFIX . 'wscGoogleGTMID', $salesChannelId);

        return !empty($containerId) ? $containerId : null;
    }

    public function isServerSideGTMEnabled(?string $salesChannelId = null): bool
    {
        return $this->getConfigBool('wscGoogleServerSideEnabled', $salesChannelId);
    }

    public function getServerSideGTMUrl(?string $salesChannelId = null): ?string
    {
        $url = $this->systemConfigService->getString(self::CONFIG_PREFIX . 'wscGoogleServerSideURL', $salesChannelId);

        return !empty($url) ? rtrim($url, '/') : null;
    }

    public function isDebugEnabled(?string $salesChannelId = null): bool
    {
        return $this->getConfigBool('wscDataLayerDebug', $salesChannelId);
    }

    public function isGoogleDataLayerEnabled(?string $salesChannelId = null): bool
    {
        return $this->getConfigBool('wscDataLayerGoogle', $salesChannelId);
    }

    /**
     * Liest einen Boolean-Config-Wert – kompatibel mit alten PHP-bool-Werten und neuen String-Werten ('true'/'false').
     */
    private function getConfigBool(string $key, ?string $salesChannelId): bool
    {
        $value = $this->systemConfigService->get(self::CONFIG_PREFIX . $key, $salesChannelId);

        return $value === true || $value === 'true';
    }
}
