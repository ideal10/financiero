<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Query;
use Modules\Contabilidad\LegacyNames;
use mysqli;

/**
 * El contribuyente de un recibo de caja: el que se le puso
 * (`tesoreciboscaja.contribuyente`) o, si está vacío, el de su liquidación.
 *
 * Cambiarlo no toca la liquidación: el predio, la declaración o el recaudo
 * siguen a nombre de quien estaban, también en AMS.
 */
final readonly class ContribuyenteRecibo
{
    /** El documento, para una consulta con `tesoreciboscaja AS r`. */
    public const string SQL = "(CASE WHEN r.contribuyente <> '' THEN r.contribuyente ELSE CASE r.tipo
            WHEN '1' THEN (SELECT l.tercero FROM tesoliquidapredial AS l WHERE l.idpredial = r.id_recaudo LIMIT 1)
            WHEN '2' THEN (SELECT i.tercero FROM tesoindustria AS i WHERE i.id_industria = r.id_recaudo LIMIT 1)
            WHEN '3' THEN (SELECT c.tercero FROM tesorecaudos AS c WHERE c.id_recaudo = r.id_recaudo LIMIT 1)
        END END)";

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * El documento del contribuyente de un recibo, vacío si no se sabe.
     */
    public function of(int $number): string
    {
        // El recibo de un acuerdo de predial tiene en id_recaudo el número del acuerdo, no una liquidación.
        $row = Query::select(
            $this->connection,
            'SELECT r.contribuyente, '.self::SQL.' AS documento,
                    (SELECT a.tercero FROM tesoacuerdopredial AS a WHERE FIND_IN_SET(?, a.recibo) > 0 AND '.OrigenRecibo::IS_INFERRED.' LIMIT 1) AS acuerdo
               FROM tesoreciboscaja AS r WHERE r.id_recibos = ?',
            [(string) $number, (string) $number, (string) $number],
        )[0] ?? [];

        return (string) (($row['contribuyente'] ?? '') === '' ? $row['acuerdo'] ?? $row['documento'] ?? '' : $row['contribuyente']);
    }

    /**
     * "documento - nombre", para la auditoría.
     */
    public function label(string $document): string
    {
        return trim($document.' - '.(new LegacyNames($this->connection))->thirdParty($document), ' -');
    }

    /**
     * El documento como está en los terceros.
     *
     * @throws InvalidReciboCaja si no existe o está inactivo
     */
    public function active(string $document): string
    {
        $stored = Query::select($this->connection, "SELECT cedulanit FROM terceros WHERE cedulanit = ? AND estado = 'S' LIMIT 1", [trim($document)])[0]['cedulanit'] ?? '';
        if ((string) $stored === '') {
            throw new InvalidReciboCaja("El contribuyente {$document} no existe o está inactivo: elija otro.");
        }

        return (string) $stored;
    }
}
