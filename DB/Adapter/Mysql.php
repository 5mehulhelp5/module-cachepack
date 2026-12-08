<?php
declare(strict_types=1);

namespace Storeframe\Cachepack\DB\Adapter;

use Storeframe\Cachepack\Model\Engine;

/**
 * The shop's MySQL adapter with one change: while the page pack is active, query() asks the pack first.
 * Put in place by a DI preference (MysqlFactory creates the adapter through the object manager).
 * When the pack is not active the override costs one static boolean check.
 */
class Mysql extends \Magento\Framework\DB\Adapter\Pdo\Mysql
{
    /** set by the engine only while it is active in this request */
    public static bool $on = false;

    public function query($sql, $bind = [])
    {
        if (!self::$on) {
            return parent::query($sql, $bind);
        }
        return Engine::query($this, $sql, $bind);
    }

    /**
     * The unchanged core path (multi-statement check, DDL check, _prepareQuery, retry on lost connection, logger).
     * @internal for the pack only
     */
    public function cachepackRealQuery($sql, $bind = [])
    {
        return parent::query($sql, $bind);
    }

    private ?string $cachepackConn = null;

    /** which database this connection talks to: part of every remembered answer's key */
    public function cachepackConn(): string
    {
        return $this->cachepackConn ??= (string)($this->_config['host'] ?? '') . '/' . (string)($this->_config['dbname'] ?? '');
    }

    /** a query hook makes _prepareQuery() call out to other code: the pack then stays out of that statement */
    public function cachepackHasQueryHook(): bool
    {
        return !empty($this->_queryHook);
    }
}
