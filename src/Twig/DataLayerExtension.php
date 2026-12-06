<?php

declare(strict_types=1);

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * DataLayer Twig Extension
 *
 * Backwards compatibility: Custom DataLayer Entries wurden entfernt,
 * aber die Twig-Funktionen bleiben für Template-Kompatibilität
 */
class DataLayerExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('wsc_datalayer_custom_entries', [$this, 'getCustomEntries']),
            new TwigFunction('wsc_datalayer_entries_by_scope', [$this, 'getEntriesByScope']),
        ];
    }

    /**
     * @deprecated Custom Entries wurden entfernt - nutze Event Config stattdessen
     */
    public function getCustomEntries(): array
    {
        return [];
    }

    /**
     * @deprecated Custom Entries wurden entfernt - nutze Event Config stattdessen
     */
    public function getEntriesByScope(string $scope): array
    {
        return [];
    }
}
