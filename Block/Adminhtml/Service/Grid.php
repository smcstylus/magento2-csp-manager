<?php
/**
 * SMCstylus_CspManager – Services grid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Service;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;
use SMCstylus\CspManager\Model\PresetLibrary;
use SMCstylus\CspManager\Model\ResourceModel\Service\CollectionFactory;

class Grid extends Extended
{
    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param Context $context
     * @param BackendHelper $backendHelper
     * @param CollectionFactory $collectionFactory
     * @param array $data
     */
    public function __construct(Context $context, BackendHelper $backendHelper, CollectionFactory $collectionFactory, array $data = [])
    {
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('smcstylusCspServiceGrid');
        $this->setDefaultSort('category');
        $this->setDefaultDir('ASC');
        $this->setDefaultLimit(200);
        $this->setSaveParametersInSession(true);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $collection = $this->collectionFactory->create();
        $collection->getSelect()->columns([
            // a preset whose hosts differ from the library's
            'is_modified' => new \Zend_Db_Expr('IF(main_table.is_preset = 1 AND main_table.hosts <> main_table.default_hosts, 1, 0)'),
        ]);
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareColumns()
    {
        $categories = array_map(static fn ($label) => __($label), PresetLibrary::CATEGORIES);
        $this->addColumn('is_enabled', [
            'header' => __('Status'),
            'index' => 'is_enabled',
            'type' => 'options',
            'options' => [1 => __('Enabled'), 0 => __('Disabled')],
            'width' => '90px',
        ]);
        $this->addColumn('name', ['header' => __('Service'), 'index' => 'name']);
        $this->addColumn('category', [
            'header' => __('Category'),
            'index' => 'category',
            'type' => 'options',
            'options' => $categories,
        ]);
        $this->addColumn('hosts', [
            'header' => __('Hosts'),
            'index' => 'hosts',
            'filter' => false,
            'sortable' => false,
            'renderer' => Grid\Renderer\Hosts::class,
        ]);
        $this->addColumn('store_ids', [
            'header' => __('Store Views'),
            'index' => 'store_ids',
            'filter' => false,
            'sortable' => false,
            'renderer' => Grid\Renderer\Scope::class,
        ]);
        $this->addColumn('is_preset', [
            'header' => __('Source'),
            'index' => 'is_preset',
            'type' => 'options',
            'options' => [1 => __('Library'), 0 => __('Custom')],
            'width' => '90px',
        ]);
        $this->addColumn('update_available', [
            'header' => __('Library Update'),
            'index' => 'update_available',
            'type' => 'options',
            'options' => [1 => __('Available'), 0 => __('No')],
            'width' => '110px',
        ]);
        $this->addColumn('is_modified', [
            'header' => __('Edited'),
            'index' => 'is_modified',
            'filter' => false,
            'type' => 'options',
            'options' => [1 => __('Yes'), 0 => __('No')],
            'width' => '80px',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('service_id');
        $this->getMassactionBlock()->setFormFieldName('service_ids');
        $this->getMassactionBlock()->addItem('enable', [
            'label' => __('Enable'),
            'url' => $this->getUrl('*/*/massStatus', ['status' => 1]),
        ]);
        $this->getMassactionBlock()->addItem('disable', [
            'label' => __('Disable'),
            'url' => $this->getUrl('*/*/massStatus', ['status' => 0]),
        ]);
        $this->getMassactionBlock()->addItem('delete', [
            'label' => __('Delete (custom services only)'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => __('Delete the selected custom services?'),
        ]);

        return parent::_prepareMassaction();
    }

    /**
     * @inheritdoc
     */
    public function getRowUrl($row)
    {
        return $this->getUrl('*/*/edit', ['service_id' => $row->getId()]);
    }
}
