<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Plugin;

use Magento\Framework\App\Cache\TypeListInterface;
use Storeframe\Cachepack\Model\Engine;

/**
 * When any cache type is cleaned (admin Cache Management "Refresh", bin/magento cache:clean <type>, code that calls
 * cleanType after an import or a rule apply), Cachepack forgets everything it remembered. Someone who refreshes the
 * page cache expects fresh pages; a pack that outlived that refresh would rebuild them from old answers.
 */
class CacheTypeList
{
    public function afterCleanType(TypeListInterface $subject, $result, $typeCode = null)
    {
        Engine::typeCleaned();
        return $result;
    }
}
