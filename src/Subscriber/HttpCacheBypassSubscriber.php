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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Subscriber;

use Shopware\Core\Framework\Adapter\Cache\Event\HttpCacheKeyEvent;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\ChatbotUserAgentMatcher;

/**
 * Shopwares eigener HTTP-Cache liefert bei einem Cache-Treffer die Antwort direkt aus dem
 * Store aus, OHNE den Request durch den Kernel laufen zu lassen – `kernel.terminate` feuert
 * dabei bewusst nicht (siehe Symfony\Component\HttpKernel\HttpCache\HttpCache::terminate(),
 * Kommentar "Do not call any listeners in case of a cache hit"). MatomoChatbotTracker (hängt
 * an kernel.terminate) würde für gecachte Treffer also nie laufen, selbst wenn ein echter
 * KI-Chatbot die Seite abruft.
 *
 * Dieser Subscriber erzwingt für erkannte KI-Chatbot-Requests einen garantierten Cache-Miss
 * über Shopwares offiziellen Erweiterungspunkt HttpCacheKeyEvent::$isCacheable (ausgewertet in
 * Shopware\Core\Framework\Adapter\Cache\Http\CacheStore::lookup()) – die Seite wird für Bots
 * dann immer frisch durch PHP gerendert, ohne den Cache für normale Besucher zu beeinflussen.
 */
class HttpCacheBypassSubscriber implements EventSubscriberInterface
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    public function __construct(
        private readonly ChatbotUserAgentMatcher $chatbotMatcher,
        private readonly SystemConfigService $systemConfigService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            HttpCacheKeyEvent::class => 'onCacheKey',
        ];
    }

    public function onCacheKey(HttpCacheKeyEvent $event): void
    {
        if (!$event->isCacheable) {
            return;
        }

        // Zu diesem sehr frühen Zeitpunkt (vor Sales-Channel-Context-Auflösung) ist keine
        // Sales-Channel-ID verfügbar – es gilt immer die globale Plugin-Konfiguration.
        if (!$this->systemConfigService->getBool(self::CONFIG_PREFIX . 'enableChatbotTracking')) {
            return;
        }

        $userAgent = (string) $event->request->headers->get('User-Agent', '');
        if (!$this->chatbotMatcher->matches($userAgent, null)) {
            return;
        }

        $event->isCacheable = false;
    }
}
