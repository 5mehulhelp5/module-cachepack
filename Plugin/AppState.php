<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Plugin;

use Magento\Framework\App\State;
use Storeframe\Cachepack\Model\Engine;

/**
 * The engine decides at the first cache read, from the request path, whether a request is a storefront page. That is
 * before Magento knows the area, and it misses an admin under a custom path, and an API or cron entry point of a shop
 * installed in a subfolder. As soon as the area is set and is not the storefront, the engine goes passive.
 */
class AppState
{
    public function afterSetAreaCode(State $subject, $result, $code = null)
    {
        Engine::areaSet((string)$code);
        return $result;
    }
}
