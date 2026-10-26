<?php
/**
 * SMCstylus_CspManager – Inline script registry.
 *
 * The inline scripts the storefront has shown under a policy without
 * 'unsafe-inline', by hash: the approved ones are allowed, the others wait in
 * Inline Scripts for an administrator. The whole list is read once and kept in
 * the cache, so a page view costs no query; only a script never seen before is
 * written, a few per minute at most.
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
use SMCstylus\CspManager\Model\ResourceModel\InlineScript as InlineScriptResource;

class InlineScriptRegistry
{
    private const CACHE_KEY = 'smcstylus_csp_inline_scripts';

    /** Waiting scripts kept at most; a page that writes new code on every view cannot fill the table. */
    private const MAX_WAITING = 1000;

    /** Characters of code kept for the administrator to read. */
    private const CODE_LENGTH = 4000;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var CacheInterface */
    private CacheInterface $cache;

    /** @var Config */
    private Config $config;

    /** @var array<string, bool>|null approved flag by hash */
    private ?array $known = null;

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
     * @param string $hash
     * @return bool|null true approved, false waiting, null never seen
     */
    public function status(string $hash): ?bool
    {
        return $this->getKnown()[$hash] ?? null;
    }

    /**
     * Writes the scripts never seen before as waiting for approval.
     *
     * @param array<string, string> $scripts code by hash
     * @param int $storeId
     * @param string $pageUrl
     * @return int rows written
     */
    public function record(array $scripts, int $storeId, string $pageUrl): int
    {
        $written = 0;
        foreach ($scripts as $hash => $code) {
            if ($this->status($hash) !== null || $this->countWaiting() >= self::MAX_WAITING || !$this->takeSlot()) {
                continue;
            }
            $this->resource->getConnection()->insertOnDuplicate(
                $this->resource->getTableName(InlineScriptResource::TABLE),
                [
                    'hash' => $hash,
                    'code' => mb_substr(trim($code), 0, self::CODE_LENGTH),
                    'code_length' => strlen($code),
                    'document_uri' => mb_substr((string)strtok(strtok($pageUrl, '#'), '?'), 0, 512),
                    'store_id' => $storeId,
                    'is_approved' => 0,
                ],
                ['last_seen' => new \Zend_Db_Expr('CURRENT_TIMESTAMP')]
            );
            $this->known[$hash] = false;
            $written++;
        }
        if ($written) {
            $this->cache->remove(self::CACHE_KEY);
        }

        return $written;
    }

    /**
     * @param int[] $ids
     * @param bool $approved
     * @return int rows changed
     */
    public function setApproved(array $ids, bool $approved): int
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return 0;
        }
        $changed = $this->resource->getConnection()->update(
            $this->resource->getTableName(InlineScriptResource::TABLE),
            ['is_approved' => (int)$approved],
            ['script_id IN (?)' => $ids]
        );
        $this->clean();

        return $changed;
    }

    /**
     * @param int[] $ids
     * @return int rows deleted
     */
    public function delete(array $ids): int
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return 0;
        }
        $deleted = $this->resource->getConnection()->delete(
            $this->resource->getTableName(InlineScriptResource::TABLE),
            ['script_id IN (?)' => $ids]
        );
        $this->clean();

        return $deleted;
    }

    /**
     * Drops the scripts still waiting after the report retention period.
     */
    public function cleanup(): int
    {
        $deleted = $this->resource->getConnection()->delete(
            $this->resource->getTableName(InlineScriptResource::TABLE),
            [
                'is_approved = ?' => 0,
                'first_seen < ?' => date('Y-m-d H:i:s', time() - $this->config->getRetentionDays() * 86400),
            ]
        );
        $this->clean();

        return $deleted;
    }

    public function clean(): void
    {
        $this->known = null;
        $this->cache->remove(self::CACHE_KEY);
    }

    /**
     * @return array<string, bool>
     */
    private function getKnown(): array
    {
        if ($this->known === null) {
            $cached = $this->cache->load(self::CACHE_KEY);
            $this->known = $cached !== false ? (array)json_decode((string)$cached, true) : null;
        }
        if ($this->known === null) {
            $connection = $this->resource->getConnection();
            $rows = $connection->fetchPairs(
                $connection->select()->from($this->resource->getTableName(InlineScriptResource::TABLE), ['hash', 'is_approved'])
            );
            $this->known = array_map('boolval', $rows);
            $this->cache->save((string)json_encode($this->known), self::CACHE_KEY, [], 86400);
        }

        return $this->known;
    }

    private function countWaiting(): int
    {
        return count(array_filter($this->getKnown(), static fn (bool $approved): bool => !$approved));
    }

    /**
     * One more new script may be written this minute?
     */
    private function takeSlot(): bool
    {
        $key = 'smcstylus_csp_inline_' . (int)floor(time() / 60);
        $count = (int)$this->cache->load($key);
        if ($count >= $this->config->getMaxPerMinute()) {
            return false;
        }
        $this->cache->save((string)($count + 1), $key, [], 120);

        return true;
    }
}
