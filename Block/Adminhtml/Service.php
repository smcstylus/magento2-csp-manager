<?php
/**
 * SMCstylus_CspManager – Services grid container.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

class Service extends Container
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_controller = 'adminhtml_service';
        $this->_blockGroup = 'SMCstylus_CspManager';
        $this->_headerText = __('CSP Services');
        $this->_addButtonLabel = __('Add Custom Service');
        parent::_construct();
    }
}
