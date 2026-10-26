<?php
/**
 * SMCstylus_CspManager – Daily cleanup of old reports and of inline scripts left waiting.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Cron;

use SMCstylus\CspManager\Model\InlineScriptRegistry;
use SMCstylus\CspManager\Model\ViolationRecorder;

class CleanupViolations
{
    /** @var ViolationRecorder */
    private ViolationRecorder $recorder;

    /** @var InlineScriptRegistry */
    private InlineScriptRegistry $inlineScripts;

    /**
     * @param ViolationRecorder $recorder
     * @param InlineScriptRegistry $inlineScripts
     */
    public function __construct(ViolationRecorder $recorder, InlineScriptRegistry $inlineScripts)
    {
        $this->recorder = $recorder;
        $this->inlineScripts = $inlineScripts;
    }

    /**
     * Deletes the reports not seen within the retention period, and the inline
     * scripts still waiting for approval after it.
     */
    public function execute(): void
    {
        $this->recorder->cleanup();
        $this->inlineScripts->cleanup();
    }
}
