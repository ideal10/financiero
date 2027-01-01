<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Money\Cents;
use App\Query;
use mysqli;

/**
 * A property tax agreement made here (`tesoacuerdopredial*`) and how it stands:
 * what is still owed and which fiscal years a payment settles. The money of
 * every payment covers the years from the oldest one, each whole or not at all.
 *
 * Agreements signed before the whole pesos may have cents. They are compared
 * as the screen shows them, without them.
 */
final readonly class AcuerdoPredial
{
    /**
     * @param  string  $statement  the consecutive of the AMS account statement it was made from (`recibo`)
     * @param  int  $owed  in cents
     * @param  array<int, int>  $unsettled  fiscal year => its total in cents, from the oldest one
     * @param  int  $balance  what was paid and has not covered a year, in cents
     */
    private function __construct(
        public int $id,
        public string $cadastralCode,
        public string $payer,
        public string $statement,
        public int $owed,
        private array $unsettled,
        private int $balance,
    ) {
    }

    /**
     * @param  bool  $lock  holds it until the transaction ends
     *
     * @throws InvalidAbono when there is no active agreement with that number
     */
    public static function read(mysqli $connection, int $id, bool $lock = false): self
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $agreement = Query::select($connection, "SELECT codcatastral, tercero, recibo FROM tesoacuerdopredial WHERE idacuerdo = ? AND estado = 'S'{$suffix}", [$id])[0]
            ?? throw new InvalidAbono("El acuerdo {$id} no existe o no está activo.");
        $paid = Cents::nearest((string) Query::select($connection, "SELECT COALESCE(SUM(valortotal), 0) AS paid FROM tesoabono WHERE idacuerdo = ? AND tipomovimiento = '201' AND estado = 'S'{$suffix}", [$id])[0]['paid']);

        $unsettled = [];
        $total = $settled = 0;
        foreach (Query::select($connection, "SELECT vigencia, valtotal, estado FROM tesoacuerdopredial_det WHERE idacuerdo = ? ORDER BY vigencia{$suffix}", [$id]) as $year) {
            $amount = intdiv(Cents::nearest((string) $year['valtotal']), 100) * 100;
            $total += $amount;
            if ($year['estado'] === 'P') {
                $settled += $amount;
            } else {
                $unsettled[(int) $year['vigencia']] = $amount;
            }
        }

        return new self($id, (string) $agreement['codcatastral'], (string) $agreement['tercero'], trim((string) $agreement['recibo']), $total - $paid, $unsettled, $paid - $settled);
    }

    /**
     * The fiscal years a payment settles, with what earlier ones left over.
     *
     * @param  int  $amount  in cents
     * @return list<int>
     *
     * @throws InvalidAbono when it is more than what is owed
     */
    public function settledBy(int $amount): array
    {
        if ($amount > $this->owed) {
            throw new InvalidAbono('El valor del abono no puede superar a la deuda actual ('.Cents::toString(max(0, $this->owed)).').');
        }

        $left = $this->balance + $amount;
        $years = [];
        foreach ($this->unsettled as $year => $total) {
            $left -= $total;
            if ($left < 0) {
                break;
            }
            $years[] = $year;
        }

        return $years;
    }
}
