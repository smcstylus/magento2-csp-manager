<?php
/**
 * SMCstylus_CspManager – Records CSP reports sent by browsers.
 *
 * Accepts both formats: the classic report-uri body ({"csp-report": {...}})
 * and the Reporting API list ([{"type": "csp-violation", "body": {...}}]).
 * Keeps one row per directive, blocked host and store view with a hit count.
 * Inline code, eval, extensions and other non-web sources are ignored, and
 * query strings are cut, so no visitor data is stored.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CspManager\Model\ResourceModel\Violation as ViolationResource;

class ViolationRecorder
{
    /**
     * Largest request body read, in bytes. The Reporting API sends a page's
     * reports in one batch, each with the full policy, so a page with many
     * blocked resources easily posts a few hundred KB.
     */
    public const MAX_BODY = 1048576;

    /** Reports read from one request. */
    private const MAX_REPORTS = 500;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var CacheInterface */
    private CacheInterface $cache;

    /** @var Config */
    private Config $config;

    /**
     * @param ResourceConnection $resource
     * @param CacheInterface $cache
     * @param Config $config
     */
    public function __construct(ResourceConnection $resource, CacheInterface $cache, Config $config)
    {
        $this->resource = $resource;
        $this->cache = $cache;
        $this->config = $config;
    }

    /**
     * Records the reports in one request body.
     *
     * @param string $body
     * @param int $storeId
     * @return int rows recorded (one per directive and blocked host)
     */
    public function record(string $body, int $storeId): int
    {
        if ($body === '' || strlen($body) > self::MAX_BODY) {
            return 0;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return 0;
        }
        $reports = isset($decoded['csp-report']) ? [$decoded['csp-report']] : [];
        if (!$reports && array_is_list($decoded)) {
            foreach ($decoded as $item) {
                if (is_array($item) && ($item['type'] ?? '') === 'csp-violation' && is_array($item['body'] ?? null)) {
                    $reports[] = $item['body'];
                }
            }
        }

        // one row per directive and host, however often the batch repeats it
        $rows = [];
        foreach (array_slice($reports, 0, self::MAX_REPORTS) as $report) {
            $row = $this->parse((array)$report);
            if ($row !== null) {
                $key = $row['directive'] . ' ' . $row['blocked_host'];
                $row['hits'] = ($rows[$key]['hits'] ?? 0) + 1;
                $rows[$key] = $row;
            }
        }

        $recorded = 0;
        foreach ($rows as $row) {
            if (!$this->takeSlot()) {
                break;
            }
            $this->upsert($row + ['store_id' => $storeId]);
            $recorded++;
        }

        return $recorded;
    }

    /**
     * Directive, blocked host and URLs from one report; null when it is not worth keeping.
     *
     * @param array $report
     * @return array|null
     */
    public function parse(array $report): ?array
    {
        $directive = (string)($report['effective-directive'] ?? $report['effectiveDirective']
            ?? $report['violated-directive'] ?? $report['violatedDirective'] ?? '');
        $directive = strtolower(trim(explode(' ', $directive)[0]));
        // script-src-elem and the like are reported for what script-src allows
        $directive = (string)preg_replace('/-(elem|attr)$/', '', $directive);
        if (!in_array($directive, HostList::DIRECTIVES, true)) {
            return null;
        }
        $blocked = (string)($report['blocked-uri'] ?? $report['blockedURL'] ?? '');
        $parts = parse_url($blocked);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($host === '' || !in_array($scheme, ['http', 'https', 'ws', 'wss'], true)
            || !preg_match('/^[a-z0-9.-]+$/', $host)
        ) {
            return null;
        }
        $document = (string)($report['document-uri'] ?? $report['documentURL'] ?? '');

        return [
            'directive' => $directive,
            'blocked_host' => $scheme === 'wss' || $scheme === 'ws' ? $scheme . '://' . $host : $host,
            'blocked_uri' => mb_substr($this->withoutQuery($blocked), 0, 512),
            'document_uri' => mb_substr($this->withoutQuery($document), 0, 512),
        ];
    }

    /**
     * Deletes rows not seen for longer than the retention period.
     *
     * @return int rows deleted
     */
    public function cleanup(): int
    {
        $connection = $this->resource->getConnection();

        return $connection->delete(
            $this->resource->getTableName(ViolationResource::TABLE),
            ['last_seen < ?' => date('Y-m-d H:i:s', time() - $this->config->getRetentionDays() * 86400)]
        );
    }

    /**
     * @param array $row
     */
    private function upsert(array $row): void
    {
        $connection = $this->resource->getConnection();
        $now = date('Y-m-d H:i:s');
        $connection->insertOnDuplicate(
            $this->resource->getTableName(ViolationResource::TABLE),
            $row + ['first_seen' => $now, 'last_seen' => $now],
            [
                'blocked_uri',
                'document_uri',
                'last_seen',
                'hits' => new \Zend_Db_Expr('hits + VALUES(hits)'),
            ]
        );
    }

    /**
     * One more report allowed this minute?
     */
    private function takeSlot(): bool
    {
        $key = 'smcstylus_csp_reports_' . (int)floor(time() / 60);
        $count = (int)$this->cache->load($key);
        if ($count >= $this->config->getMaxPerMinute()) {
            return false;
        }
        $this->cache->save((string)($count + 1), $key, [], 120);

        return true;
    }

    /**
     * @param string $url
     * @return string
     */
    private function withoutQuery(string $url): string
    {
        return (string)strtok(strtok($url, '#'), '?');
    }
}
