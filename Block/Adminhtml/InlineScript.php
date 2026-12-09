<?php
/**
 * SMCstylus_CspManager – Inline Scripts grid container.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

class InlineScript extends Container
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_controller = 'adminhtml_inlineScript';
        $this->_blockGroup = 'SMCstylus_CspManager';
        $this->_headerText = __('Inline Scripts');
        parent::_construct();
        $this->buttonList->remove('add');
    }
}
