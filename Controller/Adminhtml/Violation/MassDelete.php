<?php
/**
 * SMCstylus_CspManager – Delete reports in bulk.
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
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CspManager\Model\ResourceModel\Violation as ViolationResource;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::violations';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Context $context
     * @param ResourceConnection $resource
     */
    public function __construct(Context $context, ResourceConnection $resource)
    {
        parent::__construct($context);
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = array_filter(array_map('intval', (array)$this->getRequest()->getParam('violation_ids')));
        if ($ids) {
            $deleted = $this->resource->getConnection()->delete(
                $this->resource->getTableName(ViolationResource::TABLE),
                ['violation_id IN (?)' => $ids]
            );
            $this->messageManager->addSuccessMessage(__('%1 row(s) deleted.', $deleted));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
