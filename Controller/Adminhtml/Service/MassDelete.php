<?php
/**
 * SMCstylus_CspManager – Delete custom services in bulk.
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
use SMCstylus\CspManager\Model\ResourceModel\Service\CollectionFactory;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\ServiceWriter;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param ServiceResource $serviceResource
     * @param ServiceWriter $writer
     */
    public function __construct(Context $context, CollectionFactory $collectionFactory, ServiceResource $serviceResource, ServiceWriter $writer)
    {
        parent::__construct($context);
        $this->collectionFactory = $collectionFactory;
        $this->serviceResource = $serviceResource;
        $this->writer = $writer;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = array_map('intval', (array)$this->getRequest()->getParam('service_ids'));
        $deleted = 0;
        $presets = 0;
        if ($ids) {
            foreach ($this->collectionFactory->create()->addFieldToFilter('service_id', ['in' => $ids]) as $service) {
                if ($service->getData('is_preset')) {
                    $presets++;
                    continue;
                }
                $this->serviceResource->delete($service);
                $deleted++;
            }
            $this->writer->changed();
        }
        $this->messageManager->addSuccessMessage(__('%1 service(s) deleted.', $deleted));
        if ($presets) {
            $this->messageManager->addNoticeMessage(__('%1 library service(s) were kept: they can only be disabled.', $presets));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
