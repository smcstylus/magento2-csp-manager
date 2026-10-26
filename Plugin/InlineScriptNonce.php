<?php
/**
 * SMCstylus_CspManager – Inline script nonce, storefront.
 *
 * Runs right before Magento writes the CSP header (Magento\Csp\Observer\Render
 * on controller_front_send_response_before). That is after the full page cache
 * stored or served the page, so the nonce in the body always matches the one
 * the header is about to carry.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Plugin;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Csp\Helper\CspNonceProvider;
use Magento\Framework\App\Response\HttpInterface;
use SMCstylus\CspManager\Model\Config;
use SMCstylus\CspManager\Model\InlineScriptNonce as Nonce;

class InlineScriptNonce
{
    /** @var Config */
    private Config $config;

    /** @var Nonce */
    private Nonce $nonce;

    /** @var CspNonceProvider */
    private CspNonceProvider $nonceProvider;

    /**
     * @param Config $config
     * @param Nonce $nonce
     * @param CspNonceProvider $nonceProvider
     */
    public function __construct(Config $config, Nonce $nonce, CspNonceProvider $nonceProvider)
    {
        $this->config = $config;
        $this->nonce = $nonce;
        $this->nonceProvider = $nonceProvider;
    }

    /**
     * @param CspRendererInterface $subject
     * @param HttpInterface $response
     * @return void
     */
    public function beforeRender(CspRendererInterface $subject, HttpInterface $response): void
    {
        if (!$this->config->isInlineScriptNonceEnabled() || !method_exists($response, 'getBody')) {
            return;
        }

        $contentType = $response->getHeader('Content-Type');
        if ($contentType && stripos((string)$contentType->getFieldValue(), 'html') === false) {
            return;
        }

        $body = $response->getBody();
        if (!is_string($body) || stripos($body, '<script') === false) {
            return;
        }

        // generateNonce() also puts the nonce in script-src, once per request.
        $response->setBody($this->nonce->apply($body, $this->nonceProvider->generateNonce()));
    }
}
