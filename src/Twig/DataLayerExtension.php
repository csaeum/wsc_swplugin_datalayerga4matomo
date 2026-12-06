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
