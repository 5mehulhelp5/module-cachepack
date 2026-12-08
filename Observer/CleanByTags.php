<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Observer;

use Magento\Framework\App\Cache\Tag\Resolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Storeframe\Cachepack\Model\Engine;

/**
 * clean_cache_by_tags is the event that makes Magento purge pages from Varnish. Cachepack forgets on the same event,
 * with the same tags, so a pack never outlives the pages it helped to build.
 */
class CleanByTags implements ObserverInterface
{
    public function __construct(private readonly Resolver $resolver)
    {
    }

    public function execute(Observer $observer): void
    {
        $object = $observer->getEvent()->getObject();
        if (!is_object($object)) {
            return;
        }
        $tags = $this->resolver->getTags($object);
        if ($tags) {
            Engine::tagsCleaned($tags);
        }
    }
}
