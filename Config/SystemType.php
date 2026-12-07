<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Config;

use Magento\Config\App\Config\Type\System;
use Storeframe\Cachepack\Model\Engine;

/**
 * System config type with one change: while the page pack is active, get($path) is served from the page type's
 * settings subset (P2); a path not in the subset takes the normal path and is added at the end of the request.
 * Put in place by a DI preference. Passive cost: one static int check per call once the engine has decided.
 */
class SystemType extends System
{
    public function get($path = '')
    {
        if ($path === '' || Engine::$state === 2) {
            return parent::get($path);
        }
        if (Engine::$state === 0) {
            Engine::boot();
            if (Engine::$state !== 1) {
                return parent::get($path);
            }
        }
        return Engine::cfg($this, (string)$path);
    }

    /** a config save (reinit) cleans the system config: the pack's settings and store-data parts go with it */
    public function clean()
    {
        parent::clean();
        Engine::configCleaned();
    }

    /** @internal the unchanged core path, for the pack only */
    public function cachepackRealGet(string $path)
    {
        return parent::get($path);
    }
}
