<?php
/**
 * SMCstylus_CspManager – Violation model.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * A host the policy blocked, per directive and store view, with a hit count.
 */
class Violation extends AbstractModel
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\Violation::class);
    }
}
