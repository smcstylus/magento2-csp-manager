<?php
/**
 * SMCstylus_CspManager – Revoke the approval of inline scripts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Controller\Adminhtml\InlineScript;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use SMCstylus\CspManager\Model\InlineScriptRegistry;

class MassRevoke extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::inline_scripts';

    /** @var InlineScriptRegistry */
    private InlineScriptRegistry $registry;

    /**
     * @param Context $context
     * @param InlineScriptRegistry $registry
     */
    public function __construct(Context $context, InlineScriptRegistry $registry)
    {
        parent::__construct($context);
        $this->registry = $registry;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $count = $this->registry->setApproved((array)$this->getRequest()->getParam('script_ids'), false);
        $this->messageManager->addSuccessMessage(__('%1 script(s) no longer approved. Flush the page cache so cached pages get the new policy.', $count));

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
