<?php
/**
 * SMCstylus_CspManager – About page block.
 *
 * What the module does and how it stands on this store: services enabled,
 * whether the storefront policy blocks or only reports, and the blocked
 * hosts of the last day. Everything else comes from SMCstylus_MainCore.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\About;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\ResourceModel\Violation as ViolationResource;
use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;

class Index extends AbstractAbout
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Context $context
     * @param ModuleMeta $moduleMeta
     * @param PluginFeed $pluginFeed
     * @param ResourceConnection $resource
     * @param array $data
     */
    public function __construct(
        Context $context,
        ModuleMeta $moduleMeta,
        PluginFeed $pluginFeed,
        ResourceConnection $resource,
        array $data = []
    ) {
        $this->resource = $resource;
        parent::__construct($context, $moduleMeta, $pluginFeed, $data);
    }

    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CspManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-shield-keyhole-line';
    }

    /**
     * @inheritdoc
     */
    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smccspmanager/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_csp_manager']);
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('On this store'),
                'items' => $this->status(),
            ],
            [
                'label' => (string)__('What it does'),
                'items' => [
                    ['icon' => 'ri-list-check-3', 'title' => (string)__('A library of services'), 'text' => (string)__('About 80 known services, from Google and Meta to Romanian couriers and payment processors, each with the hosts it needs. Tick to enable.')],
                    ['icon' => 'ri-edit-line', 'title' => (string)__('Editable'), 'text' => (string)__('Every host list can be changed, and restored to the library\'s. Library updates never overwrite an edited service.')],
                    ['icon' => 'ri-store-2-line', 'title' => (string)__('Per store view'), 'text' => (string)__('A service can apply to some store views only, and to the storefront, the admin or both.')],
                    ['icon' => 'ri-alarm-warning-line', 'title' => (string)__('Blocked by CSP'), 'text' => (string)__('Browsers report what the policy blocks; the list shows each host with a count, and Allow adds it in one click.')],
                    ['icon' => 'ri-shield-check-line', 'title' => (string)__('Never stricter'), 'text' => (string)__('Hosts are only added to directives the policy already has, so the module cannot block anything Magento allows.')],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSetupSteps(): array
    {
        return [
            ['title' => (string)__('Import what is there'), 'text' => (string)__('Run bin/magento smc:csp:import <Module> for a module whose csp_whitelist.xml holds your own hosts; add --dry-run to see the result first.')],
            ['title' => (string)__('Tick the services you use'), 'text' => (string)__('SMCstylus Tools > CSP Manager > Services. Edit a service to limit it to some store views.')],
            ['title' => (string)__('Watch Blocked by CSP'), 'text' => (string)__('Browse the store, then allow the hosts that belong to services you use. Flush the page cache after each change.')],
        ];
    }

    /**
     * Status cards for this store.
     *
     * @return array
     */
    private function status(): array
    {
        $resource = $this->resource;
        $connection = $resource->getConnection();
        $enabled = (int)$connection->fetchOne(
            $connection->select()->from($resource->getTableName(ServiceResource::TABLE), ['COUNT(*)'])->where('is_enabled = 1')
        );
        $blocked = (int)$connection->fetchOne(
            $connection->select()->from($resource->getTableName(ViolationResource::TABLE), ['COUNT(*)'])
                ->where('last_seen >= ?', date('Y-m-d H:i:s', time() - 86400))
        );
        $reportOnly = (bool)$this->_scopeConfig->getValue('csp/mode/storefront/report_only');

        return [
            ['icon' => 'ri-checkbox-multiple-line', 'title' => (string)__('%1 services enabled', $enabled), 'text' => (string)__('Their hosts are added to the storefront and admin policies as each one is set.')],
            $reportOnly
                ? ['icon' => 'ri-eye-line', 'title' => (string)__('Storefront: report only'), 'text' => (string)__('The browser loads everything and only reports; nothing is blocked yet. Magento setting: Security > Content Security Policy.')]
                : ['icon' => 'ri-lock-line', 'title' => (string)__('Storefront: blocking'), 'text' => (string)__('What the policy does not allow is not loaded. Magento setting: Security > Content Security Policy.')],
            ['icon' => 'ri-alarm-warning-line', 'title' => (string)__('%1 hosts blocked in the last 24 hours', $blocked), 'text' => (string)__('See SMCstylus Tools > CSP Manager > Blocked by CSP.')],
        ];
    }
}
