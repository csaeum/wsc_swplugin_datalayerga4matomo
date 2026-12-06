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

use Psr\Log\LoggerInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Serverseitiges Tracking von KI-Chatbots (reine Content-Fetcher ohne Rendering,
 * z. B. ChatGPT-User, PerplexityBot, ClaudeBot, GPTBot) über die Matomo HTTP Tracking API,
 * für das Matomo-Core-Plugin "BotTracking" (Report "AI Chatbot Overview").
 *
 * Diese Bots führen kein JavaScript aus und geben sich ausschließlich über ihren
 * User-Agent-String zu erkennen (siehe ChatbotUserAgentMatcher). Matomo erwartet dafür
 * recMode=1 + ua + source statt normalem rec=1-Tracking – siehe Matomos eigene
 * "custom integration"-Variante der HTTP Tracking API (ohne Cloudflare/CloudFront):
 * https://matomo.org/faq/how-to/install-ai-chatbot-tracking/
 */
class MatomoChatbotTracker
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly SystemConfigService $systemConfigService,
        private readonly ChatbotUserAgentMatcher $chatbotMatcher,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Erfasst den Request, wenn das Feature aktiv ist und der User-Agent zu einem
     * bekannten KI-Chatbot passt. Fehler werden bewusst geschluckt – das Tracking darf
     * den Seitenfluss niemals beeinflussen.
     */
    public function track(Request $request, ?string $salesChannelId): void
    {
        try {
            if (!$this->systemConfigService->getBool(self::CONFIG_PREFIX . 'enableChatbotTracking', $salesChannelId)) {
                return;
            }

            $userAgent = (string) $request->headers->get('User-Agent', '');
            if (!$this->chatbotMatcher->matches($userAgent, $salesChannelId)) {
                return;
            }

            $this->logger->info('MatomoChatbotTracker: KI-Chatbot-User-Agent erkannt', [
                'userAgent' => $userAgent,
                'url' => $request->getUri(),
            ]);

            $endpoint = $this->trackingEndpoint($salesChannelId);
            $siteId = (int) $this->systemConfigService->get(self::CONFIG_PREFIX . 'botTrackingSiteId', $salesChannelId);

            if ($endpoint === null || $siteId <= 0) {
                $this->logger->warning('MatomoChatbotTracker: Tracking übersprungen, Config unvollständig', [
                    'hasEndpoint' => $endpoint !== null,
                    'siteId' => $siteId,
                ]);

                return;
            }

            $source = trim((string) $this->systemConfigService->get(self::CONFIG_PREFIX . 'botTrackingChatbotSource', $salesChannelId));
            $tokenAuth = trim((string) $this->systemConfigService->get(self::CONFIG_PREFIX . 'botTrackingTokenAuth', $salesChannelId));

            $query = [
                'idsite' => $siteId,
                'rec' => 1,
                'recMode' => 1, // Matomo "AI Chatbot"-Modus: erwartet ua + source statt normalem Visit-Tracking
                'apiv' => 1,
                'rand' => random_int(1, PHP_INT_MAX),
                'url' => $request->getUri(),
                'action_name' => $request->getPathInfo(),
                'ua' => $userAgent,
                'source' => $source !== '' ? $source : 'Shopware',
            ];

            if ($tokenAuth !== '') {
                $query['token_auth'] = $tokenAuth;

                $clientIp = $request->getClientIp();
                if (is_string($clientIp) && $clientIp !== '') {
                    $query['cip'] = $clientIp; // echte Bot-IP übernehmen (erfordert token_auth)
                }

                // Zeitpunkt des eigentlichen Requests (nicht des asynchronen kernel.terminate-Aufrufs) übernehmen (erfordert token_auth)
                $query['cdt'] = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            }

            $referer = $request->headers->get('referer');
            if (is_string($referer) && $referer !== '') {
                $query['urlref'] = $referer;
            }

            $language = $request->headers->get('accept-language');
            if (is_string($language) && $language !== '') {
                $query['lang'] = $language;
            }

            // http_build_query() statt Symfonys 'query'-Option: Symfony lässt ';' im
            // Query-String unkodiert (RFC-3986-konform), Matomo interpretiert ein rohes ';'
            // im "ua"-Wert aber fehlerhaft und verwirft den Request lautlos – praktisch jeder
            // reale User-Agent enthält ';'. http_build_query() kodiert es zuverlässig als %3B.
            $requestUrl = $endpoint . '?' . http_build_query($query);

            $response = $this->httpClient->request('GET', $requestUrl, [
                'timeout' => 2.0,
            ]);

            // getStatusCode() erzwingt das Senden (HttpClient ist lazy). Läuft im
            // kernel.terminate, also NACH der Auslieferung – keine Wartezeit für den Bot.
            $status = $response->getStatusCode();

            if ($this->systemConfigService->getBool(self::CONFIG_PREFIX . 'botTrackingDebug', $salesChannelId)) {
                $this->logger->info('MatomoChatbotTracker: KI-Chatbot-Request getrackt', [
                    'userAgent' => $userAgent,
                    'source' => $query['source'],
                    'url' => $request->getUri(),
                    'matomoStatus' => $status,
                ]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('MatomoChatbotTracker: Tracking fehlgeschlagen', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    private function trackingEndpoint(?string $salesChannelId): ?string
    {
        $url = trim((string) $this->systemConfigService->get(self::CONFIG_PREFIX . 'botTrackingMatomoUrl', $salesChannelId));
        if ($url === '') {
            return null;
        }

        return rtrim($url, '/') . '/matomo.php';
    }
}
