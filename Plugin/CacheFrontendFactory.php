<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Plugin;

use Magento\Framework\App\Cache\Frontend\Factory;
use Magento\Framework\App\Cache\Frontend\Pool;
use Magento\Framework\Cache\FrontendInterface;
use Storeframe\Cachepack\Cache\PackFrontend;

/**
 * Wraps the "default" cache frontend, and only that one, in the pack decorator, as the outermost layer.
 *
 * Why a plugin and not the Factory "decorators" argument: that argument is set in app/etc/di.xml (primary scope); a module's
 * global di.xml argument of the same name REPLACES it as a whole when the DI config is compiled (proven: the compiled
 * global.php then listed only the module's decorator, Magento's TagScope "MAGE" and Logger decorators were gone). Repeating
 * core's two items in the module would tie it to app/etc/di.xml. A decorator also cannot see which frontend it wraps,
 * and Factory::create() applies the list twice. The Pool creates frontends after interception is configured, so the plugin
 * takes effect in compiled production mode (proven by the side-container probe).
 */
class CacheFrontendFactory
{
    public function afterCreate(Factory $subject, FrontendInterface $result, array $options = []): FrontendInterface
    {
        if (($options['frontend_id'] ?? null) !== Pool::DEFAULT_FRONTEND_ID) {
            return $result;
        }
        return new PackFrontend($result);
    }
}
