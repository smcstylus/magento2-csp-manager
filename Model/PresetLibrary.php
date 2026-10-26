<?php
/**
 * SMCstylus_CspManager – Library of known services.
 *
 * The definitions ship in data/services.json. sync() runs on every
 * setup:upgrade: a new service is added (disabled), one never edited takes
 * the new hosts, and one edited in the admin keeps its hosts and is flagged
 * "update available" when the library's differ from what it started from.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;

class PresetLibrary
{
    public const CATEGORIES = [
        'analytics' => 'Tags and analytics',
        'consent' => 'Cookie consent',
        'ads' => 'Advertising and pixels',
        'adprotection' => 'Ad fraud protection',
        'reviews' => 'Reviews and trust',
        'chat' => 'Chat and support',
        'payments' => 'Payments',
        'shipping' => 'Shipping',
        'media' => 'Maps, video and fonts',
        'cdn' => 'CDNs',
        'captcha' => 'Captcha',
        'email' => 'Email marketing',
        'search' => 'Search and recommendations',
        'other' => 'Other',
        'custom' => 'Custom',
    ];

    /** @var ComponentRegistrarInterface */
    private ComponentRegistrarInterface $componentRegistrar;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var HostList */
    private HostList $hostList;

    /** @var ServiceProvider */
    private ServiceProvider $provider;

    /**
     * @param ComponentRegistrarInterface $componentRegistrar
     * @param ResourceConnection $resource
     * @param HostList $hostList
     * @param ServiceProvider $provider
     */
    public function __construct(
        ComponentRegistrarInterface $componentRegistrar,
        ResourceConnection $resource,
        HostList $hostList,
        ServiceProvider $provider
    ) {
        $this->componentRegistrar = $componentRegistrar;
        $this->resource = $resource;
        $this->hostList = $hostList;
        $this->provider = $provider;
    }

    /**
     * The library's definitions, keyed by code.
     *
     * @return array<string, array>
     */
    public function getDefinitions(): array
    {
        $file = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, 'SMCstylus_CspManager')
            . '/data/services.json';
        $rows = json_decode((string)@file_get_contents($file), true);
        $definitions = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!empty($row['code']) && !empty($row['name'])) {
                $definitions[(string)$row['code']] = $row;
            }
        }

        return $definitions;
    }

    /**
     * Brings the services table in line with the library.
     *
     * @return array{added: int, updated: int, flagged: int}
     */
    public function sync(): array
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(ServiceResource::TABLE);
        $existing = $connection->fetchAssoc(
            $connection->select()->from($table, ['code', 'service_id', 'hosts', 'default_hosts'])->where('is_preset = 1')
        );
        $stats = ['added' => 0, 'updated' => 0, 'flagged' => 0];

        foreach ($this->getDefinitions() as $code => $definition) {
            $libraryHosts = $this->hostList->encode((array)($definition['hosts'] ?? []));
            $meta = [
                'name' => (string)$definition['name'],
                'category' => isset(self::CATEGORIES[$definition['category'] ?? '']) ? $definition['category'] : 'other',
                'description' => (string)($definition['description'] ?? ''),
                'docs_url' => (string)($definition['docs_url'] ?? ''),
                'note' => (string)($definition['note'] ?? ''),
                'default_hosts' => $libraryHosts,
            ];
            if (!isset($existing[$code])) {
                $connection->insert($table, $meta + [
                    'code' => $code,
                    'hosts' => $libraryHosts,
                    'is_preset' => 1,
                    'is_enabled' => 0,
                ]);
                $stats['added']++;
                continue;
            }
            $row = $existing[$code];
            if ((string)$row['default_hosts'] === $libraryHosts) {
                $connection->update($table, $meta, ['service_id = ?' => $row['service_id']]);
                continue;
            }
            if ((string)$row['hosts'] === (string)$row['default_hosts']) {
                // never edited: follow the library
                $connection->update($table, $meta + ['hosts' => $libraryHosts, 'update_available' => 0], ['service_id = ?' => $row['service_id']]);
                $stats['updated']++;
            } else {
                $connection->update($table, $meta + ['update_available' => 1], ['service_id = ?' => $row['service_id']]);
                $stats['flagged']++;
            }
        }
        $this->provider->clean();

        return $stats;
    }
}
