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

/**
 * Zentrale Erkennung bekannter KI-Chatbot-User-Agents (ChatGPT-User, GPTBot, ClaudeBot, …).
 * Genutzt sowohl von MatomoChatbotTracker (Tracking) als auch von HttpCacheBypassSubscriber
 * (Cache-Umgehung), damit die Liste nur an einer Stelle gepflegt werden muss.
 */
class ChatbotUserAgentMatcher
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    /**
     * Eingebaute Liste bekannter KI-Chatbot-User-Agent-Fragmente (Matomo-Doku +
     * gängige Crawler). Vergleich als Teilstring, Groß-/Kleinschreibung egal.
     *
     * @var list<string>
     */
    private const DEFAULT_CHATBOT_USER_AGENTS = [
        'ChatGPT-User',
        'OAI-SearchBot',
        'GPTBot',
        'ClaudeBot',
        'Claude-User',
        'anthropic-ai',
        'PerplexityBot',
        'Perplexity-User',
        'MistralAI-User',
        'Gemini-Deep-Research',
        'GoogleAgent',
        'NovaAct',
        'Google-Extended',
        'Applebot-Extended',
        'Bytespider',
        'CCBot',
        'Meta-ExternalAgent',
        'cohere-ai',
        'YouBot',
        'Amazonbot',
        'DuckAssistBot',
    ];

    public function __construct(private readonly SystemConfigService $systemConfigService)
    {
    }

    public function matches(string $userAgent, ?string $salesChannelId): bool
    {
        if ($userAgent === '') {
            return false;
        }

        foreach ($this->userAgents($salesChannelId) as $needle) {
            if ($needle !== '' && stripos($userAgent, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Eingebaute Liste + optionale Zusatz-User-Agents aus der Plugin-Konfiguration.
     *
     * @return list<string>
     */
    private function userAgents(?string $salesChannelId): array
    {
        $extraRaw = (string) $this->systemConfigService->get(self::CONFIG_PREFIX . 'botTrackingExtraUserAgents', $salesChannelId);
        $extra = array_values(array_filter(
            array_map('trim', explode(',', $extraRaw)),
            static fn (string $part): bool => $part !== ''
        ));

        return array_merge(self::DEFAULT_CHATBOT_USER_AGENTS, $extra);
    }
}
