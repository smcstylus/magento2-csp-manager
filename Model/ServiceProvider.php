<?php
/**
 * SMCstylus_CspManager – Enabled services, by directive.
 *
 * Reads the enabled services once and keeps the result in Magento's config
 * cache, so a page request costs one cache read. Saving a service clears it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\App\Cache\Type\Config as ConfigCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;

class ServiceProvider
{
    private const CACHE_KEY = 'smcstylus_csp_services';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var CacheInterface */
    private CacheInterface $cache;

    /** @var HostList */
    private HostList $hostList;

    /** @var array|null Enabled services, as cached */
    private ?array $services = null;

    /**
     * @param ResourceConnection $resource
     * @param CacheInterface $cache
     * @param HostList $hostList
     */
    public function __construct(ResourceConnection $resource, CacheInterface $cache, HostList $hostList)
    {
        $this->resource = $resource;
        $this->cache = $cache;
        $this->hostList = $hostList;
    }

    /**
     * Hosts to add, by directive, for one area and store view.
     *
     * @param string $area Service::AREA_FRONTEND or Service::AREA_ADMIN
     * @param int $storeId
     * @return array<string, string[]>
     */
    public function getHosts(string $area, int $storeId): array
    {
        $byDirective = [];
        foreach ($this->getEnabledServices() as $service) {
            if (!in_array($area, $service['areas'], true)
                || ($service['stores'] && !in_array($storeId, $service['stores'], true))
            ) {
                continue;
            }
            foreach ($service['hosts'] as $row) {
                foreach ($row['directives'] as $directive) {
                    $byDirective[$directive][$row['host']] = true;
                }
            }
        }

        return array_map('array_keys', $byDirective);
    }

    /**
     * Forgets the cached services; called after every change.
     */
    public function clean(): void
    {
        $this->services = null;
        $this->cache->remove(self::CACHE_KEY);
    }

    /**
     * Enabled services with their hosts, store views and areas.
     *
     * @return array<int, array{hosts: array, stores: int[], areas: string[]}>
     */
    private function getEnabledServices(): array
    {
        if ($this->services !== null) {
            return $this->services;
        }
        $cached = $this->cache->load(self::CACHE_KEY);
        if ($cached !== false) {
            $decoded = json_decode((string)$cached, true);
            if (is_array($decoded)) {
                return $this->services = $decoded;
            }
        }

        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName(ServiceResource::TABLE), ['hosts', 'store_ids', 'areas'])
                ->where('is_enabled = 1')
        );
        $services = [];
        foreach ($rows as $row) {
            $hosts = $this->hostList->decode($row['hosts']);
            if (!$hosts) {
                continue;
            }
            $services[] = [
                'hosts' => $hosts,
                'stores' => array_values(array_map('intval', array_filter(explode(',', (string)$row['store_ids']), 'strlen'))),
                'areas' => array_values(array_filter(explode(',', (string)$row['areas']))) ?: [Service::AREA_FRONTEND],
            ];
        }
        $this->cache->save(json_encode($services), self::CACHE_KEY, [ConfigCache::CACHE_TAG]);

        return $this->services = $services;
    }
}
