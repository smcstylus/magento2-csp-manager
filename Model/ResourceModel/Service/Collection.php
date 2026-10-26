<?php
/**
 * SMCstylus_CspManager – Service collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model\ResourceModel\Service;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\Service;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'service_id';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Service::class, ServiceResource::class);
    }
}
