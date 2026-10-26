<?php
/**
 * SMCstylus_CspManager – Store views column.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Service\Grid\Renderer;

use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;
use Magento\Store\Model\StoreManagerInterface;

class Scope extends AbstractRenderer
{
    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(Context $context, StoreManagerInterface $storeManager, array $data = [])
    {
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    public function render(DataObject $row)
    {
        $ids = array_filter(explode(',', (string)$row->getData('store_ids')), 'strlen');
        $areas = explode(',', (string)$row->getData('areas'));
        $label = $ids ? '' : (string)__('All');
        if ($ids) {
            $names = [];
            foreach ($this->storeManager->getStores() as $store) {
                if (in_array((string)$store->getId(), $ids, true)) {
                    $names[] = $store->getCode();
                }
            }
            $label = implode(', ', $names);
        }
        if (in_array('adminhtml', $areas, true)) {
            $label .= in_array('frontend', $areas, true) ? ' + ' . __('Admin') : ' (' . __('Admin only') . ')';
        }

        return $this->escapeHtml($label);
    }
}
