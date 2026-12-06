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
use Twig\TwigFilter;

class HashExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('hash', [$this, 'hash']),
        ];
    }

    /**
     * Hash a value using the specified algorithm
     *
     * @param mixed $value The value to hash
     * @param string $algorithm The hash algorithm (default: sha256)
     * @return string The hashed value
     */
    public function hash($value, string $algorithm = 'sha256'): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // Convert to string if not already
        $stringValue = (string) $value;

        // Validate algorithm
        if (!in_array($algorithm, hash_algos(), true)) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid hash algorithm "%s". Use one of: %s',
                $algorithm,
                implode(', ', ['md5', 'sha1', 'sha256', 'sha512'])
            ));
        }

        return hash($algorithm, $stringValue);
    }
}
