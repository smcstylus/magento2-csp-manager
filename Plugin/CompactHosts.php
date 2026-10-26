<?php
/**
 * SMCstylus_CspManager – Compact hosts.
 *
 * Shortens every fetch directive of the collected policy by the sources
 * another source of it already covers (see Model\HostCompactor). Applied to
 * the final, merged policy, so it also catches what csp_whitelist.xml files of
 * different modules declare twice.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Plugin;

use Magento\Csp\Api\Data\PolicyInterface;
use Magento\Csp\Model\CompositePolicyCollector;
use Magento\Csp\Model\Policy\FetchPolicy;
use SMCstylus\CspManager\Model\Config;
use SMCstylus\CspManager\Model\HostCompactor;

class CompactHosts
{
    /** @var Config */
    private Config $config;

    /** @var HostCompactor */
    private HostCompactor $compactor;

    /**
     * @param Config $config
     * @param HostCompactor $compactor
     */
    public function __construct(Config $config, HostCompactor $compactor)
    {
        $this->config = $config;
        $this->compactor = $compactor;
    }

    /**
     * @param CompositePolicyCollector $subject
     * @param PolicyInterface[] $policies
     * @return PolicyInterface[]
     */
    public function afterCollect(CompositePolicyCollector $subject, array $policies): array
    {
        if (!$this->config->isHostCompactingEnabled()) {
            return $policies;
        }

        foreach ($policies as $key => $policy) {
            if (!$policy instanceof FetchPolicy) {
                continue;
            }

            $hosts = $this->compactor->compact($policy->getHostSources());
            if (count($hosts) === count($policy->getHostSources())) {
                continue;
            }

            $policies[$key] = new FetchPolicy(
                $policy->getId(),
                $policy->isNoneAllowed(),
                $hosts,
                $policy->getSchemeSources(),
                $policy->isSelfAllowed(),
                $policy->isInlineAllowed(),
                $policy->isEvalAllowed(),
                $policy->getNonceValues(),
                $policy->getHashes(),
                $policy->isDynamicAllowed(),
                $policy->areEventHandlersAllowed()
            );
        }

        return $policies;
    }
}
