<?php
/**
 * SMCstylus_CspManager – Inline Scripts grid.
 *
 * The inline scripts storefront pages showed under a policy without
 * 'unsafe-inline'. Approve the ones your theme and modules write; their hash
 * is then allowed on every page that contains exactly that code.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\InlineScript;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Store\Model\System\Store as SystemStore;
use SMCstylus\CspManager\Model\ResourceModel\InlineScript\CollectionFactory;

class Grid extends Extended
{
    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var SystemStore */
    private SystemStore $systemStore;

    /**
     * @param Context $context
     * @param BackendHelper $backendHelper
     * @param CollectionFactory $collectionFactory
     * @param SystemStore $systemStore
     * @param array $data
     */
    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        CollectionFactory $collectionFactory,
        SystemStore $systemStore,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->systemStore = $systemStore;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('smcstylusCspInlineScriptGrid');
        $this->setDefaultSort('first_seen');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $this->setCollection($this->collectionFactory->create());

        return parent::_prepareCollection();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareColumns()
    {
        $this->addColumn('is_approved', [
            'header' => __('Status'),
            'index' => 'is_approved',
            'type' => 'options',
            'options' => [0 => __('Waiting'), 1 => __('Approved')],
            'width' => '100px',
        ]);
        $this->addColumn('code', [
            'header' => __('Code'),
            'index' => 'code',
            'type' => 'text',
            'truncate' => 300,
            'escape' => true,
        ]);
        $this->addColumn('code_length', ['header' => __('Bytes'), 'index' => 'code_length', 'type' => 'number', 'width' => '80px']);
        $this->addColumn('document_uri', ['header' => __('First Page'), 'index' => 'document_uri']);
        $this->addColumn('store_id', [
            'header' => __('Store View'),
            'index' => 'store_id',
            'type' => 'options',
            'options' => $this->systemStore->getStoreOptionHash(),
        ]);
        $this->addColumn('hash', ['header' => __('Hash (SHA-256)'), 'index' => 'hash']);
        $this->addColumn('first_seen', ['header' => __('First Seen'), 'index' => 'first_seen', 'type' => 'datetime']);

        return parent::_prepareColumns();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('script_id');
        $this->getMassactionBlock()->setFormFieldName('script_ids');
        $this->getMassactionBlock()->addItem('approve', [
            'label' => __('Approve'),
            'url' => $this->getUrl('*/*/massApprove'),
            'confirm' => __('Allow the selected scripts on every page that contains exactly this code?'),
        ]);
        $this->getMassactionBlock()->addItem('revoke', [
            'label' => __('Revoke Approval'),
            'url' => $this->getUrl('*/*/massRevoke'),
        ]);
        $this->getMassactionBlock()->addItem('delete', [
            'label' => __('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
        ]);

        return parent::_prepareMassaction();
    }

    /**
     * @inheritdoc
     */
    public function getRowUrl($row)
    {
        return '';
    }
}
