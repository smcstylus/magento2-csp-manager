<?php
/**
 * SMCstylus_CspManager – Module settings.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use SMCstylus\CspManager\Model\Config\Source\InlineScriptMode;

class Config
{
    private const ENABLED = 'smc_csp_manager/general/enabled';
    private const INLINE_SCRIPTS = 'smc_csp_manager/general/inline_scripts';
    private const COMPACT_HOSTS = 'smc_csp_manager/general/compact_hosts';
    private const REPORTS_ENABLED = 'smc_csp_manager/reports/enabled';
    private const RETENTION_DAYS = 'smc_csp_manager/reports/retention_days';
    private const MAX_PER_MINUTE = 'smc_csp_manager/reports/max_per_minute';

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether the enabled services are added to the policy.
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::ENABLED);
    }

    /**
     * Whether browsers are asked to report what the policy blocks.
     */
    /**
     * One of Config\Source\InlineScriptMode's values.
     */
    public function getInlineScriptMode(): string
    {
        $mode = (string)$this->scopeConfig->getValue(self::INLINE_SCRIPTS);

        return in_array($mode, [InlineScriptMode::HASH, InlineScriptMode::NONCE, InlineScriptMode::OFF], true)
            ? $mode
            : InlineScriptMode::HASH;
    }

    /**
     * Approved inline scripts allowed by their hash.
     */
    public function isInlineScriptsEnabled(): bool
    {
        return $this->getInlineScriptMode() === InlineScriptMode::HASH;
    }

    /**
     * Every inline script given the request's nonce.
     */
    public function isInlineScriptNonceEnabled(): bool
    {
        return $this->getInlineScriptMode() === InlineScriptMode::NONCE;
    }

    public function isHostCompactingEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::COMPACT_HOSTS);
    }

    public function isReportingEnabled(): bool
    {
        return $this->isEnabled() && $this->scopeConfig->isSetFlag(self::REPORTS_ENABLED);
    }

    /**
     * Days a blocked host stays listed after it was last reported.
     */
    public function getRetentionDays(): int
    {
        return max(1, (int)$this->scopeConfig->getValue(self::RETENTION_DAYS));
    }

    /**
     * Reports recorded per minute at most; the rest of a burst is dropped.
     */
    public function getMaxPerMinute(): int
    {
        return max(1, (int)$this->scopeConfig->getValue(self::MAX_PER_MINUTE));
    }
}
