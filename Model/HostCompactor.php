<?php
/**
 * SMCstylus_CspManager – Host compactor.
 *
 * Drops the sources of a directive that another source of the same directive
 * already allows: `www.paypal.com` next to `*.paypal.com`, `https://*.x.com`
 * next to `*.x.com`. The policy allows exactly what it allowed before; the
 * header only gets shorter. That matters because Apache refuses a response
 * header line longer than about 8 KB from PHP-FPM and answers with an empty
 * 500 - the checkout, which carries the most hosts, is the first page to go.
 *
 * Only plain hosts are compared. A source with a port, or a wider source with
 * a path, is left alone, and a scheme-less source covers only https (the
 * scheme a scheme-less source matches on an https page) besides itself.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

class HostCompactor
{
    private const SOURCE = '#^(?:(?<scheme>[a-z][a-z0-9+.\-]*)://)?(?<host>\*\.[^/:]+|[^/:*]+)(?::(?<port>\d+|\*))?(?<path>/.*)?$#i';

    /**
     * The sources, in their order, without those another one already covers.
     *
     * @param string[] $sources
     * @return string[]
     */
    public function compact(array $sources): array
    {
        $sources = array_values(array_unique($sources));
        $parsed = array_map([$this, 'parse'], $sources);
        $kept = [];

        foreach ($parsed as $i => $source) {
            $covered = false;
            foreach ($parsed as $j => $other) {
                // Two sources that cover each other are the same source: keep the first.
                if ($i !== $j && $this->covers($other, $source) && !($j > $i && $this->covers($source, $other))) {
                    $covered = true;
                    break;
                }
            }
            if (!$covered) {
                $kept[] = $sources[$i];
            }
        }

        return $kept;
    }

    /**
     * @param string $source
     * @return array|null scheme, host, port, path - lowercased; null when not a plain host source
     */
    private function parse(string $source): ?array
    {
        if (!preg_match(self::SOURCE, $source, $match)) {
            return null;
        }

        return [
            'scheme' => strtolower($match['scheme'] ?? ''),
            'host' => strtolower($match['host']),
            'port' => $match['port'] ?? '',
            'path' => $match['path'] ?? '',
        ];
    }

    /**
     * Whether everything $narrow allows, $wide allows too.
     */
    private function covers(?array $wide, ?array $narrow): bool
    {
        if ($wide === null || $narrow === null || $wide['port'] !== '' || $wide['path'] !== '' || $narrow['port'] !== '') {
            return false;
        }

        $schemeCovered = $wide['scheme'] === $narrow['scheme']
            || ($wide['scheme'] === '' && $narrow['scheme'] === 'https');
        if (!$schemeCovered) {
            return false;
        }

        if ($wide['host'] === $narrow['host']) {
            return true;
        }

        // `*.example.com` matches any subdomain, `*.a.example.com` included, but not example.com.
        return strpos($wide['host'], '*.') === 0
            && substr($narrow['host'], -(strlen($wide['host']) - 1)) === substr($wide['host'], 1);
    }
}
