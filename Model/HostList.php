<?php
/**
 * SMCstylus_CspManager – Host list of a service.
 *
 * A service holds a list of host sources, each with the directives it is
 * allowed in. Stored as JSON; edited as plain text, one host per line
 * followed by its directives:
 *
 *   *.hotjar.com script-src img-src connect-src
 *   wss://ws.hotjar.com connect-src
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\Exception\LocalizedException;

class HostList
{
    /** Directives a service may add hosts to. */
    public const DIRECTIVES = [
        'script-src', 'style-src', 'img-src', 'connect-src', 'font-src',
        'frame-src', 'media-src', 'child-src', 'form-action', 'manifest-src',
    ];

    /**
     * A host source: optional scheme, optional "*." wildcard, a host name, optional
     * port and path. Keywords ('self', 'unsafe-inline'), bare "*" and schemes alone
     * are refused: a service names the hosts it needs.
     */
    private const HOST_PATTERN = '~^(?:(?:https?|wss?)://)?(?:\*\.)?[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+(?::(?:\d{1,5}|\*))?(?:/[^\s;,\'"]*)?$~i';

    /** Lines a service may hold. */
    private const MAX_LINES = 200;

    /**
     * Decodes the stored JSON into [['host' => ..., 'directives' => [...]], ...].
     *
     * @param string|null $json
     * @return array<int, array{host: string, directives: string[]}>
     */
    public function decode(?string $json): array
    {
        $rows = json_decode((string)$json, true);
        if (!is_array($rows)) {
            return [];
        }
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['host'])) {
                continue;
            }
            $directives = array_values(array_intersect((array)($row['directives'] ?? []), self::DIRECTIVES));
            if ($directives) {
                $clean[] = ['host' => (string)$row['host'], 'directives' => $directives];
            }
        }

        return $clean;
    }

    /**
     * Encodes a host list for storage, in a stable order so equal lists compare equal.
     *
     * @param array $rows
     * @return string
     */
    public function encode(array $rows): string
    {
        $rows = $this->normalise($rows);

        return json_encode($rows, JSON_UNESCAPED_SLASHES);
    }

    /**
     * The text shown in the edit form.
     *
     * @param array $rows
     * @return string
     */
    public function toText(array $rows): string
    {
        $lines = [];
        foreach ($this->normalise($rows) as $row) {
            $lines[] = $row['host'] . ' ' . implode(' ', $row['directives']);
        }

        return implode("\n", $lines);
    }

    /**
     * Parses the text typed in the edit form.
     *
     * @param string $text
     * @return array<int, array{host: string, directives: string[]}>
     * @throws LocalizedException on a line that is not a host followed by directives
     */
    public function fromText(string $text): array
    {
        $rows = [];
        $lines = preg_split('/\R/', trim($text)) ?: [];
        if (count($lines) > self::MAX_LINES) {
            throw new LocalizedException(__('A service may list at most %1 hosts.', self::MAX_LINES));
        }
        foreach ($lines as $number => $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = preg_split('/[\s,]+/', $line) ?: [];
            $host = strtolower((string)array_shift($parts));
            if (!preg_match(self::HOST_PATTERN, $host)) {
                throw new LocalizedException(__('Line %1: "%2" is not a host source.', $number + 1, $host));
            }
            $directives = array_map('strtolower', $parts);
            $unknown = array_diff($directives, self::DIRECTIVES);
            if ($unknown) {
                throw new LocalizedException(__('Line %1: unknown directive "%2".', $number + 1, implode(', ', $unknown)));
            }
            if (!$directives) {
                throw new LocalizedException(__('Line %1: name at least one directive after the host.', $number + 1));
            }
            $rows[] = ['host' => $host, 'directives' => $directives];
        }

        return $this->normalise($rows);
    }

    /**
     * Merges duplicate hosts, sorts directives and hosts.
     *
     * @param array $rows
     * @return array<int, array{host: string, directives: string[]}>
     */
    public function normalise(array $rows): array
    {
        $byHost = [];
        foreach ($rows as $row) {
            $host = strtolower(trim((string)($row['host'] ?? '')));
            if ($host === '') {
                continue;
            }
            $byHost[$host] = array_merge($byHost[$host] ?? [], (array)($row['directives'] ?? []));
        }
        ksort($byHost);
        $out = [];
        foreach ($byHost as $host => $directives) {
            $directives = array_values(array_unique(array_intersect(self::DIRECTIVES, $directives)));
            if ($directives) {
                $out[] = ['host' => $host, 'directives' => $directives];
            }
        }

        return $out;
    }
}
