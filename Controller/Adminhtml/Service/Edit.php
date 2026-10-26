<?php
/**
 * SMCstylus_CspManager – Edit a service.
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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\ServiceFactory;

class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';
    public const REGISTRY_KEY = 'smcstylus_csp_service';

    /** @var PageFactory */
    private PageFactory $resultPageFactory;

    /** @var ServiceFactory */
    private ServiceFactory $serviceFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /** @var Registry */
    private Registry $registry;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param ServiceFactory $serviceFactory
     * @param ServiceResource $serviceResource
     * @param Registry $registry
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        ServiceFactory $serviceFactory,
        ServiceResource $serviceResource,
        Registry $registry
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
        $this->serviceFactory = $serviceFactory;
        $this->serviceResource = $serviceResource;
        $this->registry = $registry;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $service = $this->serviceFactory->create();
        $id = (int)$this->getRequest()->getParam('service_id');
        if ($id) {
            $this->serviceResource->load($service, $id);
            if (!$service->getId()) {
                $this->messageManager->addErrorMessage(__('This service no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }
        // what was typed before a failed save
        $typed = $this->_getSession()->getFormData(true);
        if (is_array($typed)) {
            $service->addData(['typed' => $typed]);
        }
        $this->registry->register(self::REGISTRY_KEY, $service);

        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('SMCstylus_CspManager::services');
        $page->getConfig()->getTitle()->prepend(
            $service->getId() ? (string)$service->getData('name') : (string)__('New Service')
        );

        return $page;
    }
}
