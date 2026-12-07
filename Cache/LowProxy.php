<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Cache;

use Magento\Framework\Cache\Frontend\Adapter\Symfony\LowLevelBackend;
use Magento\Framework\Cache\Frontend\Adapter\Symfony\LowLevelFrontend;
use Storeframe\Cachepack\Model\Engine;

/**
 * Stands in for the low-level frontend while the pack is active: same type, every public method forwarded; any method
 * that may write drops the pack's in-request copies first (only reads keep them).
 */
final class LowProxy extends LowLevelFrontend
{
    private object $low;

    public static function make(object $low): self
    {
        $x = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $x->low = $low;
        return $x;
    }

    private function dropCopies(): void
    {
        if (Engine::$state === 1 && Engine::$i !== null) {
            Engine::$i->forgetAll();
        }
    }

    public function getMetadatas($id)
    {
        return $this->low->getMetadatas($id);
    }

    public function getOption(string $name)
    {
        return $this->low->getOption($name);
    }

    public function getIdsMatchingTags(array $tags): array
    {
        return $this->low->getIdsMatchingTags($tags);
    }

    public function getBackend(): LowLevelBackend
    {
        $this->dropCopies();
        return $this->low->getBackend();
    }

    public function clean($mode = 'all', array $tags = []): bool
    {
        $this->dropCopies();
        return $this->low->clean($mode, $tags);
    }

    public function __call(string $method, array $arguments)
    {
        if (!in_array($method, ['getItem', 'getItems', 'hasItem'], true)) {
            $this->dropCopies();
        }
        return $this->low->$method(...$arguments);
    }
}
