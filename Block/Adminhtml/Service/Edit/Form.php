<?php
/**
 * SMCstylus_CspManager – Service edit form.
 *
 * A library service keeps its name, category and texts from the library;
 * its hosts, store views and areas can be changed. A custom service has all
 * fields editable.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Service\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Store\Model\System\Store as SystemStore;
use SMCstylus\CspManager\Controller\Adminhtml\Service\Edit as EditController;
use SMCstylus\CspManager\Model\HostList;
use SMCstylus\CspManager\Model\PresetLibrary;
use SMCstylus\CspManager\Model\Service;

class Form extends Generic
{
    /** @var SystemStore */
    private SystemStore $systemStore;

    /** @var HostList */
    private HostList $hostList;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param SystemStore $systemStore
     * @param HostList $hostList
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        SystemStore $systemStore,
        HostList $hostList,
        array $data = []
    ) {
        $this->systemStore = $systemStore;
        $this->hostList = $hostList;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareForm()
    {
        /** @var Service $service */
        $service = $this->_coreRegistry->registry(EditController::REGISTRY_KEY);
        $typed = (array)$service->getData('typed');
        $isPreset = (bool)$service->getData('is_preset');
        $value = static fn (string $key, $default = null) => $typed[$key] ?? $service->getData($key) ?? $default;

        $form = $this->_formFactory->create([
            'data' => ['id' => 'edit_form', 'action' => $this->getUrl('*/*/save'), 'method' => 'post'],
        ]);
        $form->setUseContainer(true);
        if ($service->getId()) {
            $form->addField('service_id', 'hidden', ['name' => 'service_id', 'value' => $service->getId()]);
        }

        $fieldset = $form->addFieldset('service_fieldset', ['legend' => __('Service')]);
        if ($isPreset) {
            $fieldset->addField('name_note', 'note', [
                'label' => __('Service'),
                'text' => '<strong>' . $this->escapeHtml($service->getData('name')) . '</strong> — '
                    . $this->escapeHtml(__(PresetLibrary::CATEGORIES[$service->getData('category')] ?? 'Other'))
                    . '<br>' . $this->escapeHtml($service->getData('description'))
                    . ($service->getData('docs_url')
                        ? '<br><a href="' . $this->escapeUrl($service->getData('docs_url')) . '" target="_blank" rel="noopener">'
                            . $this->escapeHtml(__('Vendor documentation')) . '</a>'
                        : ''),
            ]);
            if ($service->getData('note')) {
                $fieldset->addField('library_note', 'note', [
                    'label' => __('Note'),
                    'text' => $this->escapeHtml($service->getData('note')),
                ]);
            }
            if ($service->getData('update_available')) {
                $fieldset->addField('update_note', 'note', [
                    'label' => __('Library Update'),
                    'text' => '<span class="message message-notice notice">'
                        . $this->escapeHtml(__('The library now lists other hosts for this service. Your edited hosts are kept; "Apply the Library Update" replaces them. The library lists:'))
                        . '</span><pre>' . $this->escapeHtml($this->hostList->toText($this->hostList->decode($service->getData('default_hosts')))) . '</pre>',
                ]);
            }
        } else {
            $fieldset->addField('name', 'text', [
                'name' => 'name',
                'label' => __('Name'),
                'required' => true,
                'value' => $value('name'),
            ]);
            $fieldset->addField('category', 'select', [
                'name' => 'category',
                'label' => __('Category'),
                'values' => $this->categoryOptions(),
                'value' => $value('category', 'custom'),
            ]);
            $fieldset->addField('description', 'textarea', [
                'name' => 'description',
                'label' => __('Description'),
                'style' => 'height:4em;',
                'value' => $value('description'),
            ]);
            $fieldset->addField('docs_url', 'text', [
                'name' => 'docs_url',
                'label' => __('Documentation Link'),
                'class' => 'validate-url',
                'value' => $value('docs_url'),
            ]);
        }
        $fieldset->addField('is_enabled', 'select', [
            'name' => 'is_enabled',
            'label' => __('Status'),
            'values' => [['value' => 1, 'label' => __('Enabled')], ['value' => 0, 'label' => __('Disabled')]],
            'value' => (int)$value('is_enabled', 0),
        ]);

        $hostsText = isset($typed['hosts_text'])
            ? (string)$typed['hosts_text']
            : $this->hostList->toText($this->hostList->decode($service->getData('hosts')));
        $hostsFieldset = $form->addFieldset('hosts_fieldset', ['legend' => __('Hosts')]);
        $hostsFieldset->addField('hosts_text', 'textarea', [
            'name' => 'hosts_text',
            'label' => __('Allowed Hosts'),
            'style' => 'height:18em; font-family:monospace;',
            'value' => $hostsText,
            'note' => __(
                'One host per line, then the directives it is allowed in, e.g. "*.example.com script-src img-src connect-src". '
                . 'Directives: %1. Lines starting with # are ignored.',
                implode(', ', HostList::DIRECTIVES)
            ),
        ]);

        $scopeFieldset = $form->addFieldset('scope_fieldset', ['legend' => __('Where It Applies')]);
        $scopeFieldset->addField('store_ids', 'multiselect', [
            'name' => 'store_ids[]',
            'label' => __('Store Views'),
            'values' => $this->systemStore->getStoreValuesForForm(false, false),
            'value' => isset($typed['store_ids']) ? (array)$typed['store_ids'] : $service->getStoreIdList(),
            'note' => __('None selected: every store view.'),
        ]);
        $scopeFieldset->addField('areas', 'multiselect', [
            'name' => 'areas[]',
            'label' => __('Areas'),
            'size' => 2,
            'values' => [
                ['value' => Service::AREA_FRONTEND, 'label' => __('Storefront')],
                ['value' => Service::AREA_ADMIN, 'label' => __('Admin')],
            ],
            'value' => isset($typed['areas']) ? (array)$typed['areas'] : $service->getAreaList(),
        ]);

        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @return array
     */
    private function categoryOptions(): array
    {
        $options = [];
        foreach (PresetLibrary::CATEGORIES as $code => $label) {
            $options[] = ['value' => $code, 'label' => __($label)];
        }

        return $options;
    }
}
