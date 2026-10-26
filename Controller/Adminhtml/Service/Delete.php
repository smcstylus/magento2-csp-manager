<?php
/**
 * SMCstylus_CspManager – Delete a custom service.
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

class Delete extends Action implements HttpPostActionInterface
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
        if (!$service->getId()) {
            $this->messageManager->addErrorMessage(__('This service no longer exists.'));
        } elseif ($service->getData('is_preset')) {
            $this->messageManager->addErrorMessage(__('A library service cannot be deleted; disable it instead.'));
        } else {
            $this->serviceResource->delete($service);
            $this->writer->changed();
            $this->messageManager->addSuccessMessage(__('"%1" has been deleted.', $service->getData('name')));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
