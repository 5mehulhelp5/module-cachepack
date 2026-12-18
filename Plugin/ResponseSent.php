<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\Plugin;

use Magento\Framework\App\Response\Http;
use Storeframe\Cachepack\Model\Engine;

/**
 * Under Sleipnir a failed request runs its shutdown functions before an error status is set, so the status still reads
 * 200 there. Marks that Magento sent its response, so the engine learns only from a page that was answered. Does nothing
 * outside Sleipnir.
 */
class ResponseSent
{
    public function afterSendResponse(Http $subject, $result)
    {
        if (!\defined('SLEIPNIR')) {
            return $result;
        }
        Engine::$sent = true;
        return $result;
    }
}
