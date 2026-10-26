<?php
/**
 * SMCstylus_CspManager – Blocked by CSP grid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Violation;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Store\Model\System\Store as SystemStore;
use SMCstylus\CspManager\Model\HostList;
use SMCstylus\CspManager\Model\ResourceModel\Violation\CollectionFactory;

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
        $this->setId('smcstylusCspViolationGrid');
        $this->setDefaultSort('last_seen');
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
        $this->addColumn('last_seen', ['header' => __('Last Seen'), 'index' => 'last_seen', 'type' => 'datetime']);
        $this->addColumn('blocked_host', ['header' => __('Blocked Host'), 'index' => 'blocked_host']);
        $this->addColumn('directive', [
            'header' => __('Directive'),
            'index' => 'directive',
            'type' => 'options',
            'options' => array_combine(HostList::DIRECTIVES, HostList::DIRECTIVES),
        ]);
        $this->addColumn('hits', ['header' => __('Reports'), 'index' => 'hits', 'type' => 'number', 'width' => '80px']);
        $this->addColumn('blocked_uri', ['header' => __('Last Blocked URL'), 'index' => 'blocked_uri']);
        $this->addColumn('document_uri', ['header' => __('On Page'), 'index' => 'document_uri']);
        $this->addColumn('store_id', [
            'header' => __('Store View'),
            'index' => 'store_id',
            'type' => 'options',
            'options' => $this->systemStore->getStoreOptionHash(),
        ]);
        $this->addColumn('first_seen', ['header' => __('First Seen'), 'index' => 'first_seen', 'type' => 'datetime']);

        return parent::_prepareColumns();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('violation_id');
        $this->getMassactionBlock()->setFormFieldName('violation_ids');
        $this->getMassactionBlock()->addItem('allow', [
            'label' => __('Allow (add to "Allowed from reports")'),
            'url' => $this->getUrl('*/*/allow'),
            'confirm' => __('Allow the selected hosts in their directive?'),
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
