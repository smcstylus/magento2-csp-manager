<?php
/**
 * SMCstylus_CspManager – Service model.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * A service: a named list of host sources added to the policy when enabled,
 * optionally only on some store views and areas.
 */
class Service extends AbstractModel
{
    public const AREA_FRONTEND = 'frontend';
    public const AREA_ADMIN = 'adminhtml';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\Service::class);
    }

    /**
     * Store view IDs the service is limited to; empty for every store view.
     *
     * @return int[]
     */
    public function getStoreIdList(): array
    {
        $ids = array_filter(explode(',', (string)$this->getData('store_ids')), 'strlen');

        return array_values(array_map('intval', $ids));
    }

    /**
     * Areas the service applies to.
     *
     * @return string[]
     */
    public function getAreaList(): array
    {
        $areas = array_intersect(
            explode(',', (string)$this->getData('areas')),
            [self::AREA_FRONTEND, self::AREA_ADMIN]
        );

        return array_values($areas) ?: [self::AREA_FRONTEND];
    }

    /**
     * Whether the hosts were edited away from the library's.
     */
    public function isModified(): bool
    {
        return (bool)$this->getData('is_preset')
            && (string)$this->getData('hosts') !== (string)$this->getData('default_hosts');
    }
}
