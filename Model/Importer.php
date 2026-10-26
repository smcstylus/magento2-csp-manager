<?php
/**
 * SMCstylus_CspManager – Import from a module's csp_whitelist.xml.
 *
 * Shops often add their own hosts to some module's csp_whitelist.xml, where
 * the next update of that module wipes them. The import reads the file,
 * enables every library service it finds there, and puts every host and
 * directive no enabled service covers into one custom service, "Imported from
 * <module>": nothing the file allowed is lost. The file itself is not changed.
 *
 * A service is found when each of its hosts has a counterpart in the file:
 * the same host, or a wildcard covering it either way (*.hotjar.com and
 * wss://ws.hotjar.com match wss://*.hotjar.com), except a wildcard on a domain
 * many vendors share. http:// and https:// are ignored when comparing.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\CspManager\Model\ResourceModel\Service\CollectionFactory;

class Importer
{
    /**
     * Domains many vendors serve from: a wildcard on one of them (*.google.com) covers
     * Google Pay, Maps and reCAPTCHA alike, so it does not count as finding a service.
     * It still counts as allowing the hosts it covers.
     */
    private const SHARED_DOMAINS = [
        'google.com', 'googleapis.com', 'gstatic.com', 'doubleclick.net', 'cloudflare.com',
        'facebook.com', 'facebook.net', 'amazonaws.com', 'cloudfront.net',
    ];

    /** @var ComponentRegistrarInterface */
    private ComponentRegistrarInterface $componentRegistrar;

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var HostList */
    private HostList $hostList;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /**
     * @param ComponentRegistrarInterface $componentRegistrar
     * @param CollectionFactory $collectionFactory
     * @param HostList $hostList
     * @param ServiceWriter $writer
     */
    public function __construct(
        ComponentRegistrarInterface $componentRegistrar,
        CollectionFactory $collectionFactory,
        HostList $hostList,
        ServiceWriter $writer
    ) {
        $this->componentRegistrar = $componentRegistrar;
        $this->collectionFactory = $collectionFactory;
        $this->hostList = $hostList;
        $this->writer = $writer;
    }

    /**
     * Reads the hosts of a module's csp_whitelist.xml.
     *
     * @param string $module e.g. Vendor_Module
     * @return array<int, array{host: string, directives: string[]}>
     * @throws LocalizedException when the module or its file cannot be read
     */
    public function read(string $module): array
    {
        $path = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, $module);
        if (!$path) {
            throw new LocalizedException(__('Module %1 is not installed.', $module));
        }
        $file = $path . '/etc/csp_whitelist.xml';
        $xml = is_file($file) ? simplexml_load_file($file) : false;
        if ($xml === false) {
            throw new LocalizedException(__('%1 has no readable etc/csp_whitelist.xml.', $module));
        }
        $rows = [];
        foreach ($xml->xpath('//policy') ?: [] as $policy) {
            $directive = (string)$policy['id'];
            if (!in_array($directive, HostList::DIRECTIVES, true)) {
                continue;
            }
            foreach ($policy->xpath('.//value[@type="host"]') ?: [] as $value) {
                $host = strtolower(trim((string)$value));
                if ($host !== '') {
                    $rows[] = ['host' => $host, 'directives' => [$directive]];
                }
            }
        }

        return $this->hostList->normalise($rows);
    }

    /**
     * Imports a module's hosts.
     *
     * @param string $module
     * @param bool $dryRun report what would change, change nothing
     * @return array{enabled: string[], leftover: array, service: string|null}
     * @throws LocalizedException
     */
    public function import(string $module, bool $dryRun = false): array
    {
        $imported = $this->index($this->read($module));
        $covered = [];
        $enabled = [];

        $presets = $this->collectionFactory->create()->addFieldToFilter('is_preset', 1);
        foreach ($presets as $service) {
            $hosts = $this->index($this->hostList->decode($service->getData('hosts')));
            if (!$hosts || !$this->listsAll(array_keys($imported), array_keys($hosts))) {
                continue;
            }
            $enabled[] = (string)$service->getData('name');
            foreach ($hosts as $host => $directives) {
                $covered[$host] = array_merge($covered[$host] ?? [], $directives);
            }
            if (!$dryRun && !$service->getData('is_enabled')) {
                $service->setData('is_enabled', 1);
                $this->writer->save($service);
            }
        }

        $leftover = [];
        foreach ($imported as $host => $directives) {
            $missing = $directives;
            foreach ($covered as $serviceHost => $serviceDirectives) {
                if ($this->covers($serviceHost, $host)) {
                    $missing = array_diff($missing, $serviceDirectives);
                }
            }
            if ($missing) {
                $leftover[] = ['host' => $host, 'directives' => array_values($missing)];
            }
        }
        $code = 'custom_imported_' . strtolower((string)preg_replace('/[^A-Za-z0-9]+/', '_', $module));
        if ($leftover && !$dryRun) {
            $this->writer->addToCustom(
                $code,
                (string)__('Imported from %1', $module),
                $leftover,
                (string)__('Hosts from %1/etc/csp_whitelist.xml that no library service covers.', $module)
            );
        }

        return ['enabled' => $enabled, 'leftover' => $leftover, 'service' => $leftover ? $code : null];
    }

    /**
     * Whether each wanted host has a counterpart among the listed ones.
     *
     * @param string[] $listed
     * @param string[] $wanted
     * @return bool
     */
    private function listsAll(array $listed, array $wanted): bool
    {
        foreach ($wanted as $host) {
            $found = false;
            foreach ($listed as $candidate) {
                if ($this->covers($host, $candidate)
                    || ($this->covers($candidate, $host) && !$this->isSharedWildcard($candidate))
                ) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether host source $a allows everything $b names.
     *
     * @param string $a
     * @param string $b
     * @return bool
     */
    private function covers(string $a, string $b): bool
    {
        [$schemeA, $restA] = $this->split($a);
        [$schemeB, $restB] = $this->split($b);
        if ($schemeA !== $schemeB) {
            return false;
        }
        if ($restA === $restB) {
            return true;
        }

        return str_starts_with($restA, '*.')
            && (str_ends_with($restB, substr($restA, 1)) || $restB === substr($restA, 2));
    }

    /**
     * Whether a host source is a wildcard on a domain many vendors share.
     *
     * @param string $host
     * @return bool
     */
    private function isSharedWildcard(string $host): bool
    {
        $rest = $this->split($host)[1];

        return str_starts_with($rest, '*.') && in_array(substr($rest, 2), self::SHARED_DOMAINS, true);
    }

    /**
     * Scheme (empty for http/https) and the rest of a host source, lower case, no trailing slash.
     *
     * @param string $host
     * @return string[]
     */
    private function split(string $host): array
    {
        $host = rtrim(strtolower($host), '/');
        if (preg_match('~^(wss?)://(.+)$~', $host, $m)) {
            return [$m[1], $m[2]];
        }

        return ['', (string)preg_replace('~^https?://~', '', $host)];
    }

    /**
     * @param array $rows
     * @return array<string, string[]> directives by host
     */
    private function index(array $rows): array
    {
        $byHost = [];
        foreach ($rows as $row) {
            $byHost[$row['host']] = array_merge($byHost[$row['host']] ?? [], $row['directives']);
        }

        return $byHost;
    }
}
