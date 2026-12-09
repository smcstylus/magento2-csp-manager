<?php
/**
 * SMCstylus_CspManager – Violation collection.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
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
