<?php
/**
 * SMCstylus_CspManager – Inline script collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model\ResourceModel\InlineScript;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\CspManager\Model\InlineScript;
use SMCstylus\CspManager\Model\ResourceModel\InlineScript as InlineScriptResource;

class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'script_id';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(InlineScript::class, InlineScriptResource::class);
    }
}
