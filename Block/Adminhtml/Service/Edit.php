<?php
/**
 * SMCstylus_CspManager – Service edit page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Service;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;
use SMCstylus\CspManager\Controller\Adminhtml\Service\Edit as EditController;

class Edit extends Container
{
    /** @var Registry */
    private Registry $registry;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param array $data
     */
    public function __construct(Context $context, Registry $registry, array $data = [])
    {
        $this->registry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_objectId = 'service_id';
        $this->_controller = 'adminhtml_service';
        $this->_blockGroup = 'SMCstylus_CspManager';
        parent::_construct();

        $this->buttonList->update('save', 'label', __('Save Service'));
        $this->buttonList->add('saveandcontinue', [
            'label' => __('Save and Continue Edit'),
            'class' => 'save',
            'data_attribute' => [
                'mage-init' => ['button' => ['event' => 'saveAndContinueEdit', 'target' => '#edit_form']],
            ],
        ], -100);

        $service = $this->registry->registry(EditController::REGISTRY_KEY);
        if (!$service || !$service->getId() || $service->getData('is_preset')) {
            $this->buttonList->remove('delete');
        }
        if ($service && $service->getData('is_preset')) {
            $label = $service->getData('update_available') ? __('Apply the Library Update') : __('Restore the Library Hosts');
            $this->buttonList->add('restore', [
                'label' => $label,
                'onclick' => sprintf(
                    "deleteConfirm('%s', '%s', {data: {}})",
                    $this->escapeJs((string)__('Replace the hosts of this service with the library\'s?')),
                    $this->getUrl('*/*/restore', ['service_id' => $service->getId()])
                ),
            ], -50);
        }
    }

    /**
     * @inheritdoc
     */
    public function getHeaderText()
    {
        $service = $this->registry->registry(EditController::REGISTRY_KEY);

        return $service && $service->getId() ? (string)$service->getData('name') : __('New Service');
    }
}
