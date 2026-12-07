<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Console\Command;

use Magento\Framework\App\Cache\Frontend\Pool;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Cache\CacheConstants;
use Storeframe\Cachepack\Model\Engine;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * cachepack:status, cachepack:on, cachepack:off (one class, registered three times in etc/di.xml)
 *  status shows the switch files and whether the module can work
 *  on     creates var/cachepack/enabled (the pack works from the next request)
 *  off    removes it and cleans the pack's own cache tag CACHEPACK
 */
class CachepackCommand extends Command
{
    public function __construct(
        private readonly DirectoryList $dirs,
        private readonly Pool $pool,
        private readonly string $action = 'status'
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $about = [
            'status' => 'Cachepack: shows the switch and whether the module can work',
            'on' => 'Cachepack: switches the module on (creates var/cachepack/enabled)',
            'off' => 'Cachepack: switches the module off and cleans what it remembered',
        ];
        $this->setName('cachepack:' . $this->action)->setDescription($about[$this->action] ?? 'Cachepack');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dir = $this->dirs->getPath(DirectoryList::VAR_DIR) . '/' . Engine::DIR;
        $on = $dir . '/' . Engine::ENABLED;
        switch ($this->action) {
            case 'on':
                if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
                    $output->writeln('<error>cannot create ' . $dir . '</error>');
                    return 1;
                }
                if (!touch($on)) {
                    $output->writeln('<error>cannot create ' . $on . '</error>');
                    return 1;
                }
                $output->writeln('Cachepack on (' . $on . ')');
                return 0;
            case 'off':
                if (is_file($on) && !unlink($on)) {
                    $output->writeln('<error>cannot remove ' . $on . '</error>');
                    return 1;
                }
                $this->pool->get(Pool::DEFAULT_FRONTEND_ID)->clean(CacheConstants::CLEANING_MODE_MATCHING_TAG, [Engine::TAG]);
                $output->writeln('Cachepack off; cache tag ' . Engine::TAG . ' cleaned');
                return 0;
            case 'status':
                $output->writeln('switch: ' . (is_file($on) ? 'on' : 'off') . ' (' . $on . ')');
                $output->writeln('verify: ' . (is_file($dir . '/' . Engine::VERIFY) ? 'on' : 'off') . ' (' . $dir . '/' . Engine::VERIFY . ')');
                $output->writeln('igbinary: ' . (extension_loaded('igbinary') ? 'loaded' : 'MISSING (pack stays passive)'));
                $output->writeln('log: ' . $this->dirs->getPath(DirectoryList::LOG) . '/' . Engine::LOG);
                return 0;
        }
        $output->writeln('<error>unknown action</error>');
        return 2;
    }
}
