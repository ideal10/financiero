<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use Throwable;

/**
 * One transaction on the recorder's mysqli `$connection`, undone when
 * anything in it fails. It cannot be nested.
 */
trait TransaccionPaa
{
    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function transaction(callable $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $work();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
