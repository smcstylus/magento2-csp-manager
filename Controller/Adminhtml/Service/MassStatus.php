<?php
/**
 * SMCstylus_CspManager – Enable or disable services in bulk.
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
use SMCstylus\CspManager\Model\HostList;
use SMCstylus\CspManager\Model\ResourceModel\Service\CollectionFactory;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\ServiceWriter;

class MassStatus extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /** @var HostList */
    private HostList $hostList;

    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param ServiceResource $serviceResource
     * @param ServiceWriter $writer
     * @param HostList $hostList
     */
    public function __construct(
        Context $context,
        CollectionFactory $collectionFactory,
        ServiceResource $serviceResource,
        ServiceWriter $writer,
        HostList $hostList
    ) {
        parent::__construct($context);
        $this->collectionFactory = $collectionFactory;
        $this->serviceResource = $serviceResource;
        $this->writer = $writer;
        $this->hostList = $hostList;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = array_map('intval', (array)$this->getRequest()->getParam('service_ids'));
        $status = (int)(bool)$this->getRequest()->getParam('status');
        $changed = 0;
        $skipped = 0;
        if ($ids) {
            foreach ($this->collectionFactory->create()->addFieldToFilter('service_id', ['in' => $ids]) as $service) {
                if ($status && !$this->hostList->decode($service->getData('hosts'))) {
                    $skipped++;
                    continue;
                }
                $service->setData('is_enabled', $status);
                $this->serviceResource->save($service);
                $changed++;
            }
            $this->writer->changed();
        }
        $this->messageManager->addSuccessMessage(__('%1 service(s) updated.', $changed));
        if ($skipped) {
            $this->messageManager->addNoticeMessage(__('%1 service(s) have no hosts and were left disabled.', $skipped));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
