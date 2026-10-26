<?php
/**
 * SMCstylus_CspManager – Inline script modes.
 *
 * How the storefront lets inline scripts run on pages whose policy has no
 * 'unsafe-inline' (Magento's checkout).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class InlineScriptMode implements OptionSourceInterface
{
    public const OFF = 'off';
    public const HASH = 'hash';
    public const NONCE = 'nonce';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::HASH, 'label' => __('Approved Scripts, by Hash (recommended)')],
            ['value' => self::NONCE, 'label' => __('Every Inline Script, with a Nonce (weaker)')],
            ['value' => self::OFF, 'label' => __('Off')],
        ];
    }
}
