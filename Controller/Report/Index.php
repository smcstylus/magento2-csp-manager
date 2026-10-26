<?php
/**
 * SMCstylus_CspManager – CSP report endpoint.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Controller\Report;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CspManager\Model\Config;
use SMCstylus\CspManager\Model\ViolationRecorder;

/**
 * Browsers POST their CSP reports here, without a form key, so the request is
 * exempt from CSRF validation. It always answers 204 with an empty body.
 */
class Index implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var RawFactory */
    private RawFactory $rawFactory;

    /** @var ViolationRecorder */
    private ViolationRecorder $recorder;

    /** @var Config */
    private Config $config;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param RequestInterface $request
     * @param RawFactory $rawFactory
     * @param ViolationRecorder $recorder
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        RequestInterface $request,
        RawFactory $rawFactory,
        ViolationRecorder $recorder,
        Config $config,
        StoreManagerInterface $storeManager
    ) {
        $this->request = $request;
        $this->rawFactory = $rawFactory;
        $this->recorder = $recorder;
        $this->config = $config;
        $this->storeManager = $storeManager;
    }

    /**
     * @return Raw
     */
    public function execute()
    {
        if ($this->config->isReportingEnabled()) {
            try {
                $length = (int)$this->request->getServer('CONTENT_LENGTH');
                if ($length > 0 && $length <= ViolationRecorder::MAX_BODY) {
                    $this->recorder->record(
                        (string)$this->request->getContent(),
                        (int)$this->storeManager->getStore()->getId()
                    );
                }
            } catch (\Throwable $e) {
                // a report that cannot be stored is dropped; the page that sent it is unaffected
            }
        }

        return $this->rawFactory->create()
            ->setHttpResponseCode(204)
            ->setHeader('Cache-Control', 'no-store', true)
            ->setContents('');
    }

    /**
     * @inheritdoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
