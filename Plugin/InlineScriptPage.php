<?php
/**
 * SMCstylus_CspManager – Inline scripts, storefront page.
 *
 * Hands the page to the inline script guard right before Magento collects the
 * policy and writes the CSP header (Magento\Csp\Observer\Render, on
 * controller_front_send_response_before). The page is not changed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Plugin;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\HttpInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CspManager\Model\Config;
use SMCstylus\CspManager\Model\InlineScriptGuard;

class InlineScriptPage
{
    /** @var Config */
    private Config $config;

    /** @var InlineScriptGuard */
    private InlineScriptGuard $guard;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * @param Config $config
     * @param InlineScriptGuard $guard
     * @param StoreManagerInterface $storeManager
     * @param RequestInterface $request
     */
    public function __construct(
        Config $config,
        InlineScriptGuard $guard,
        StoreManagerInterface $storeManager,
        RequestInterface $request
    ) {
        $this->config = $config;
        $this->guard = $guard;
        $this->storeManager = $storeManager;
        $this->request = $request;
    }

    /**
     * @param CspRendererInterface $subject
     * @param HttpInterface $response
     * @return void
     */
    public function beforeRender(CspRendererInterface $subject, HttpInterface $response): void
    {
        if (!$this->config->isInlineScriptsEnabled() || !method_exists($response, 'getBody')) {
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

        $this->guard->setPage(
            $body,
            (int)$this->storeManager->getStore()->getId(),
            method_exists($this->request, 'getUriString') ? (string)$this->request->getUriString() : ''
        );
    }
}
