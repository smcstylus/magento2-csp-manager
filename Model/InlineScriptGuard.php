<?php
/**
 * SMCstylus_CspManager – Inline script guard.
 *
 * Where a page's script-src has no 'unsafe-inline' (Magento's checkout since
 * 2.4.6-p4, for PCI DSS 4.0), adds the hashes of the approved inline scripts
 * the page contains and records the ones never seen before, for approval.
 * Where 'unsafe-inline' is allowed it does nothing: hashes there would switch
 * 'unsafe-inline' off in the browser.
 *
 * The page is handed over right before Magento writes the CSP header, after
 * the full page cache stored or served it, so the hashes are those of what the
 * browser receives.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Csp\Api\Data\PolicyInterface;
use Magento\Csp\Model\Policy\FetchPolicy;

class InlineScriptGuard
{
    /** @var Config */
    private Config $config;

    /** @var InlineScripts */
    private InlineScripts $inlineScripts;

    /** @var InlineScriptRegistry */
    private InlineScriptRegistry $registry;

    /** @var array{html: string, store: int, url: string}|null */
    private ?array $page = null;

    /** @var bool */
    private bool $recorded = false;

    /**
     * @param Config $config
     * @param InlineScripts $inlineScripts
     * @param InlineScriptRegistry $registry
     */
    public function __construct(Config $config, InlineScripts $inlineScripts, InlineScriptRegistry $registry)
    {
        $this->config = $config;
        $this->inlineScripts = $inlineScripts;
        $this->registry = $registry;
    }

    /**
     * The page whose policy is about to be collected.
     */
    public function setPage(string $html, int $storeId, string $url): void
    {
        $this->page = ['html' => $html, 'store' => $storeId, 'url' => $url];
    }

    /**
     * @param PolicyInterface[] $policies
     * @return PolicyInterface[]
     */
    public function apply(array $policies): array
    {
        if ($this->page === null || !$this->config->isInlineScriptsEnabled()) {
            return $policies;
        }

        foreach ($policies as $key => $policy) {
            if (!$policy instanceof FetchPolicy || $policy->getId() !== 'script-src'
                || $policy->isInlineAllowed() || $policy->isNoneAllowed()
            ) {
                continue;
            }

            $approved = [];
            $unknown = [];
            foreach ($this->inlineScripts->find($this->page['html']) as $hash => $code) {
                $status = $this->registry->status($hash);
                if ($status === true) {
                    $approved[$hash] = 'sha256';
                } elseif ($status === null) {
                    $unknown[$hash] = $code;
                }
            }

            if ($unknown && !$this->recorded) {
                $this->recorded = true;
                $this->registry->record($unknown, $this->page['store'], $this->page['url']);
            }

            if ($approved) {
                $policies[$key] = new FetchPolicy(
                    $policy->getId(),
                    false,
                    $policy->getHostSources(),
                    $policy->getSchemeSources(),
                    $policy->isSelfAllowed(),
                    false,
                    $policy->isEvalAllowed(),
                    $policy->getNonceValues(),
                    $policy->getHashes() + $approved,
                    $policy->isDynamicAllowed(),
                    $policy->areEventHandlersAllowed()
                );
            }
        }

        return $policies;
    }
}
