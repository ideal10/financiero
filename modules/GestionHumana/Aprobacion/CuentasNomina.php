<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Query;
use mysqli;

/**
 * Las cuentas de los conceptos contables de nómina (`conceptoscontables_det`, módulo 2). Se toma
 * la parametrización más nueva aunque empiece después del documento, como siempre: la condición
 * de la fecha de getConceptoDet() nunca filtró.
 */
final class CuentasNomina
{
    private const string MODULO = '2';

    /** @var array<string, array{cuenta: string, asociada: string}> */
    private array $leidas = [];

    /** @var array<string, string>|null */
    private ?array $sectores = null;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * La cuenta del gasto y la que lo deja por pagar.
     *
     * @param  string  $tipo  F, IN o CP
     * @param  string  $sector  el de la inversión; vacío, el primero del concepto
     * @return array{cuenta: string, asociada: string}  vacías si no hay
     */
    public function gasto(string $concepto, string $tipo, string $centro, string $sector = ''): array
    {
        return $this->leer($concepto, $tipo, $centro, 'debito', $sector === '' ? '' : $this->delSector($sector));
    }

    /** La cuenta donde queda por pagar lo que se le descuenta al empleado. */
    public function porPagar(string $concepto, string $tipo, string $centro): string
    {
        return $this->leer($concepto, $tipo, $centro, 'credito', '')['cuenta'];
    }

    /** @return array{cuenta: string, asociada: string} */
    private function leer(string $concepto, string $tipo, string $centro, string $lado, string $prefijo): array
    {
        return $this->leidas["$concepto|$tipo|$centro|$lado|$prefijo"] ??= array_map(strval(...), Query::select(
            $this->connection,
            "SELECT cuenta, asociado_a AS asociada FROM conceptoscontables_det
              WHERE estado = 'S' AND modulo = ? AND codigo = ? AND tipo = ? AND cc = ? AND $lado = 'S' AND cuenta LIKE CONCAT(?, '%')
              ORDER BY fechainicial DESC, id_det LIMIT 1",
            [self::MODULO, $concepto, $tipo, $centro, $prefijo],
        )[0] ?? ['cuenta' => '', 'asociada' => '']);
    }

    private function delSector(string $sector): string
    {
        $this->sectores ??= array_column(Query::select($this->connection, 'SELECT id_sector, id_cuenta FROM ccpet_cuentasectores ORDER BY id DESC'), 'id_cuenta', 'id_sector');

        return (string) ($this->sectores[$sector] ?? '');
    }
}
