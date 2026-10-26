<?php
/**
 * SMCstylus_CspManager – Inline script hashes.
 *
 * Adds the hashes of the approved inline scripts of the current storefront
 * page to the collected policy (see Model\InlineScriptGuard). Without a page
 * handed over - the admin, an API call - the policy is returned unchanged.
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
use SMCstylus\CspManager\Model\InlineScriptGuard;

class InlineScriptHashes
{
    /** @var InlineScriptGuard */
    private InlineScriptGuard $guard;

    /**
     * @param InlineScriptGuard $guard
     */
    public function __construct(InlineScriptGuard $guard)
    {
        $this->guard = $guard;
    }

    /**
     * @param CompositePolicyCollector $subject
     * @param PolicyInterface[] $policies
     * @return PolicyInterface[]
     */
    public function afterCollect(CompositePolicyCollector $subject, array $policies): array
    {
        return $this->guard->apply($policies);
    }
}
