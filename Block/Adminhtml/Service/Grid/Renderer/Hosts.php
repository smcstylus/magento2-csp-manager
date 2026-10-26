<?php
/**
 * SMCstylus_CspManager – Hosts column: the first hosts and how many.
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
use SMCstylus\CspManager\Model\HostList;

class Hosts extends AbstractRenderer
{
    /** @var HostList */
    private HostList $hostList;

    /**
     * @param Context $context
     * @param HostList $hostList
     * @param array $data
     */
    public function __construct(Context $context, HostList $hostList, array $data = [])
    {
        $this->hostList = $hostList;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    public function render(DataObject $row)
    {
        $hosts = array_column($this->hostList->decode($row->getData('hosts')), 'host');
        if (!$hosts) {
            return '<em>' . $this->escapeHtml(__('none')) . '</em>';
        }
        $shown = $this->escapeHtml(implode(', ', array_slice($hosts, 0, 3)));
        $more = count($hosts) > 3 ? ' ' . $this->escapeHtml(__('+ %1 more', count($hosts) - 3)) : '';

        return $shown . $more;
    }
}
