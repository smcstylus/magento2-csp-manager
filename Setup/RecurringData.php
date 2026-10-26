<?php
/**
 * SMCstylus_CspManager – Library sync on every setup:upgrade.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Setup;

use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use SMCstylus\CspManager\Model\PresetLibrary;

class RecurringData implements InstallDataInterface
{
    /** @var PresetLibrary */
    private PresetLibrary $library;

    /**
     * @param PresetLibrary $library
     */
    public function __construct(PresetLibrary $library)
    {
        $this->library = $library;
    }

    /**
     * @inheritdoc
     */
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context)
    {
        $this->library->sync();
    }
}
