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
 * cachepack:status, cachepack:on, cachepack:off, cachepack:admin-on, cachepack:admin-off (one class, registered five times in etc/di.xml)
 *  status shows the switch files and whether the module can work
 *  on     creates var/cachepack/enabled (the pack works from the next request)
 *  off    removes it and cleans the pack's own cache tag CACHEPACK
 *  admin-on / admin-off  create or remove var/cachepack/admin: admin pages are served only while both switches are on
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
            'admin-on' => 'Cachepack: also speeds up admin pages (creates var/cachepack/admin; needs cachepack:on)',
            'admin-off' => 'Cachepack: stops touching admin pages',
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
                // nothing remembered before this moment may be used (a switch file removed by hand leaves packs behind)
                $this->pool->get(Pool::DEFAULT_FRONTEND_ID)->clean(CacheConstants::CLEANING_MODE_MATCHING_TAG, [Engine::TAG]);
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
            case 'admin-on':
            case 'admin-off':
                $adm = $dir . '/' . Engine::ADMIN;
                if ($this->action === 'admin-on') {
                    if ((!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) || !touch($adm)) {
                        $output->writeln('<error>cannot create ' . $adm . '</error>');
                        return 1;
                    }
                } elseif (is_file($adm) && !unlink($adm)) {
                    $output->writeln('<error>cannot remove ' . $adm . '</error>');
                    return 1;
                }
                $this->pool->get(Pool::DEFAULT_FRONTEND_ID)->clean(CacheConstants::CLEANING_MODE_MATCHING_TAG, [Engine::TAG]);
                $output->writeln('Cachepack for admin pages ' . ($this->action === 'admin-on' ? 'on' : 'off') . ' (' . $adm . ')'
                    . ($this->action === 'admin-on' && !is_file($on) ? '; the main switch is off, run cachepack:on' : ''));
                return 0;
            case 'status':
                $output->writeln('switch: ' . (is_file($on) ? 'on' : 'off') . ' (' . $on . ')');
                $output->writeln('admin pages: ' . (is_file($dir . '/' . Engine::ADMIN) ? 'on' : 'off') . ' (' . $dir . '/' . Engine::ADMIN . ')');
                $output->writeln('verify: ' . (is_file($dir . '/' . Engine::VERIFY) ? 'on' : 'off') . ' (' . $dir . '/' . Engine::VERIFY . ')');
                $output->writeln('igbinary: ' . (extension_loaded('igbinary') ? 'loaded' : 'MISSING (pack stays passive)'));
                // a class preference has one winner: another extension replacing the same class switches that part off silently
                $om = \Magento\Framework\App\ObjectManager::getInstance();
                $db = $om->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
                $output->writeln('database hook: ' . ($db instanceof \Storeframe\Cachepack\DB\Adapter\Mysql ? 'in place' : 'REPLACED by ' . get_class($db) . ' (no database answers)'));
                $cfg = $om->get(\Magento\Config\App\Config\Type\System::class);
                $output->writeln('settings hook: ' . ($cfg instanceof \Storeframe\Cachepack\Config\SystemType ? 'in place' : 'REPLACED by ' . get_class($cfg) . ' (no settings subset, config saves not followed)'));
                $front = $this->pool->get(Pool::DEFAULT_FRONTEND_ID);
                $output->writeln('cache hook: ' . ($front instanceof \Storeframe\Cachepack\Cache\PackFrontend ? 'in place' : 'not outermost: ' . get_class($front)));
                $output->writeln('log: ' . $this->dirs->getPath(DirectoryList::LOG) . '/' . Engine::LOG);
                return 0;
        }
        $output->writeln('<error>unknown action</error>');
        return 2;
    }
}
