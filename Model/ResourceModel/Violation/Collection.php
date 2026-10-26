<?php
/**
 * SMCstylus_CspManager – Violation collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model\ResourceModel\Violation;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\CspManager\Model\ResourceModel\Violation as ViolationResource;
use SMCstylus\CspManager\Model\Violation;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'violation_id';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Violation::class, ViolationResource::class);
    }
}
