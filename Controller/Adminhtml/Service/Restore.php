<?php
/**
 * SMCstylus_CspManager – Back to the library's hosts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Controller\Adminhtml\Service;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\ServiceFactory;
use SMCstylus\CspManager\Model\ServiceWriter;

/**
 * Replaces a library service's hosts with the library's current ones; also
 * how an "update available" is applied.
 */
class Restore extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';

    /** @var ServiceFactory */
    private ServiceFactory $serviceFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /**
     * @param Context $context
     * @param ServiceFactory $serviceFactory
     * @param ServiceResource $serviceResource
     * @param ServiceWriter $writer
     */
    public function __construct(Context $context, ServiceFactory $serviceFactory, ServiceResource $serviceResource, ServiceWriter $writer)
    {
        parent::__construct($context);
        $this->serviceFactory = $serviceFactory;
        $this->serviceResource = $serviceResource;
        $this->writer = $writer;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $service = $this->serviceFactory->create();
        $this->serviceResource->load($service, (int)$this->getRequest()->getParam('service_id'));
        if (!$service->getId() || !$service->getData('is_preset')) {
            $this->messageManager->addErrorMessage(__('Only a library service has library hosts to go back to.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }
        $service->setData('hosts', $service->getData('default_hosts'));
        $service->setData('update_available', 0);
        $this->writer->save($service);
        $this->messageManager->addSuccessMessage(__('"%1" lists the library\'s hosts again.', $service->getData('name')));

        return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['service_id' => $service->getId()]);
    }
}
