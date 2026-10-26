<?php
/**
 * SMCstylus_CspManager – bin/magento smc:csp:import <Module> [--dry-run]
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use SMCstylus\CspManager\Model\Importer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ImportCommand extends Command
{
    /** @var Importer */
    private Importer $importer;

    /** @var State */
    private State $state;

    /**
     * @param Importer $importer
     * @param State $state
     */
    public function __construct(Importer $importer, State $state)
    {
        $this->importer = $importer;
        $this->state = $state;
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure()
    {
        $this->setName('smc:csp:import')
            ->setDescription('Import the hosts of a module\'s csp_whitelist.xml into CSP Manager')
            ->addArgument('module', InputArgument::REQUIRED, 'Module name, e.g. Vendor_Module')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change, change nothing');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->state->setAreaCode(Area::AREA_ADMINHTML);
        } catch (\Throwable $e) {
            // area already set
        }
        $dryRun = (bool)$input->getOption('dry-run');
        try {
            $result = $this->importer->import((string)$input->getArgument('module'), $dryRun);
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
        $output->writeln(($dryRun ? 'Would enable: ' : 'Enabled: ') . (implode(', ', $result['enabled']) ?: 'none'));
        foreach ($result['leftover'] as $row) {
            $output->writeln('  ' . ($dryRun ? 'would add ' : 'added ') . $row['host'] . ' ' . implode(' ', $row['directives']));
        }
        if ($result['service']) {
            $output->writeln(($dryRun ? 'Into the custom service ' : 'Custom service: ') . $result['service']);
        }

        return Command::SUCCESS;
    }
}
