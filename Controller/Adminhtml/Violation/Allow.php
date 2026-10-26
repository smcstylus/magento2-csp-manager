<?php
/**
 * SMCstylus_CspManager – Allow blocked hosts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Controller\Adminhtml\Violation;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\CspManager\Model\ResourceModel\Violation\CollectionFactory;
use SMCstylus\CspManager\Model\ResourceModel\Violation as ViolationResource;
use SMCstylus\CspManager\Model\ServiceWriter;

/**
 * Adds the selected blocked hosts, each with its directive, to the custom
 * service "Allowed from reports" and removes them from the list.
 */
class Allow extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var ViolationResource */
    private ViolationResource $violationResource;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param ViolationResource $violationResource
     * @param ServiceWriter $writer
     */
    public function __construct(Context $context, CollectionFactory $collectionFactory, ViolationResource $violationResource, ServiceWriter $writer)
    {
        parent::__construct($context);
        $this->collectionFactory = $collectionFactory;
        $this->violationResource = $violationResource;
        $this->writer = $writer;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = array_map('intval', (array)($this->getRequest()->getParam('violation_ids') ?: [$this->getRequest()->getParam('violation_id')]));
        $rows = [];
        $violations = $this->collectionFactory->create()->addFieldToFilter('violation_id', ['in' => array_filter($ids)]);
        foreach ($violations as $violation) {
            $rows[] = ['host' => (string)$violation->getData('blocked_host'), 'directives' => [(string)$violation->getData('directive')]];
        }
        if ($rows) {
            $service = $this->writer->addToCustom(
                ServiceWriter::ALLOWED_FROM_REPORTS,
                (string)__('Allowed from reports'),
                $rows,
                (string)__('Hosts allowed from the Blocked by CSP list.')
            );
            foreach ($violations as $violation) {
                $this->violationResource->delete($violation);
            }
            $this->messageManager->addSuccessMessage(
                __('%1 host(s) added to "%2". Flush the page cache so cached pages get the new policy.', count($rows), $service->getData('name'))
            );
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
