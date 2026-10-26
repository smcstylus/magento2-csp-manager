<?php
/**
 * SMCstylus_CspManager – Changes to services from code (import, "Allow").
 *
 * Every change clears the cached services and marks the page cache invalid,
 * since cached pages carry the old policy header.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;

class ServiceWriter
{
    /** Code of the service the "Allow" action adds to. */
    public const ALLOWED_FROM_REPORTS = 'custom_allowed_from_reports';

    /** @var ServiceFactory */
    private ServiceFactory $serviceFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /** @var HostList */
    private HostList $hostList;

    /** @var ServiceProvider */
    private ServiceProvider $provider;

    /** @var TypeListInterface */
    private TypeListInterface $cacheTypeList;

    /**
     * @param ServiceFactory $serviceFactory
     * @param ServiceResource $serviceResource
     * @param HostList $hostList
     * @param ServiceProvider $provider
     * @param TypeListInterface $cacheTypeList
     */
    public function __construct(
        ServiceFactory $serviceFactory,
        ServiceResource $serviceResource,
        HostList $hostList,
        ServiceProvider $provider,
        TypeListInterface $cacheTypeList
    ) {
        $this->serviceFactory = $serviceFactory;
        $this->serviceResource = $serviceResource;
        $this->hostList = $hostList;
        $this->provider = $provider;
        $this->cacheTypeList = $cacheTypeList;
    }

    /**
     * Loads a service by code, or a new one with that code.
     *
     * @param string $code
     * @return Service
     */
    public function load(string $code): Service
    {
        $service = $this->serviceFactory->create();
        $this->serviceResource->load($service, $code, 'code');
        if (!$service->getId()) {
            $service->setData('code', $code);
        }

        return $service;
    }

    /**
     * Adds hosts to a custom service, creating it enabled when it does not exist.
     *
     * @param string $code
     * @param string $name
     * @param array $rows [['host' => ..., 'directives' => [...]], ...]
     * @param string $description
     * @return Service
     */
    public function addToCustom(string $code, string $name, array $rows, string $description = ''): Service
    {
        $service = $this->load($code);
        if (!$service->getId()) {
            $service->addData([
                'name' => $name,
                'category' => 'custom',
                'description' => $description,
                'is_preset' => 0,
                'is_enabled' => 1,
                'areas' => Service::AREA_FRONTEND,
                'store_ids' => '',
            ]);
        }
        $current = $this->hostList->decode($service->getData('hosts'));
        $service->setData('hosts', $this->hostList->encode(array_merge($current, $rows)));
        $this->save($service);

        return $service;
    }

    /**
     * Saves a service and invalidates what depends on it.
     *
     * @param Service $service
     */
    public function save(Service $service): void
    {
        $this->serviceResource->save($service);
        $this->changed();
    }

    /**
     * Clears the cached services and flags the page cache.
     */
    public function changed(): void
    {
        $this->provider->clean();
        $this->cacheTypeList->invalidate(PageCache::TYPE_IDENTIFIER);
    }
}
