<?php
/**
 * SMCstylus_CspManager – Policy collector.
 *
 * Adds the hosts of the enabled services to Magento's policy, next to what
 * csp_whitelist.xml files and the CSP settings already allow. Registered in
 * Magento\Csp\Model\CompositePolicyCollector; Magento's mergers join equal
 * directives into one.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Csp\Api\PolicyCollectorInterface;
use Magento\Csp\Model\Policy\FetchPolicy;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class ServicesCollector implements PolicyCollectorInterface
{
    /** @var Config */
    private Config $config;

    /** @var ServiceProvider */
    private ServiceProvider $provider;

    /** @var State */
    private State $state;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param ServiceProvider $provider
     * @param State $state
     * @param StoreManagerInterface $storeManager
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        ServiceProvider $provider,
        State $state,
        StoreManagerInterface $storeManager,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->provider = $provider;
        $this->state = $state;
        $this->storeManager = $storeManager;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @inheritdoc
     */
    public function collect(array $defaultPolicies = []): array
    {
        if (!$this->config->isEnabled()) {
            return $defaultPolicies;
        }
        try {
            $area = $this->state->getAreaCode() === Area::AREA_ADMINHTML
                ? Service::AREA_ADMIN
                : Service::AREA_FRONTEND;
            $hosts = $this->provider->getHosts($area, (int)$this->storeManager->getStore()->getId());
        } catch (\Throwable $e) {
            // A policy without the extra hosts is better than a page that fails
            $this->loggerManager->getForModule('SMCstylus_CspManager')
                ->error('Could not read the enabled services', ['error' => $e->getMessage()]);
            return $defaultPolicies;
        }

        // Only directives the policy already has: one that is absent restricts nothing,
        // and adding it with these hosts alone would block everything else, 'self' too
        $present = [];
        foreach ($defaultPolicies as $policy) {
            $present[$policy->getId()] = true;
        }
        $policies = $defaultPolicies;
        foreach ($hosts as $directive => $hostSources) {
            if (isset($present[$directive])) {
                $policies[] = new FetchPolicy($directive, false, $hostSources);
            }
        }

        return $policies;
    }
}
