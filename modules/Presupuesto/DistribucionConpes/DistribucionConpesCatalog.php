<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use Illuminate\Database\Connection;

/**
 * Lo que leen las pantallas de la distribución CONPES, como lo leían
 * ccp-distribucionconpes.php y ccp-editadistribucionconpes.php.
 *
 * Se conserva a propósito, cada cosa con su test:
 * - los ingresos son los de tesorería activos de tipo SGP, por código, y su
 *   etiqueta es "código - estado - nombre" ("50 - S - SGP EDUCACION"), que
 *   es lo que llevan los detalles de los comprobantes guardados;
 * - las cuentas de un ingreso salen de sus líneas de `tesoingresos_det` del
 *   último año (cualquiera sea la fecha del documento), con su porcentaje;
 * - de cada concepto, la fecha de inicio es la última en o antes de la
 *   fecha del documento entre las filas con cuenta (de cualquier estado), y
 *   las cuentas son las activas con esa fecha, sin mirar el centro de costo.
 */
final class DistribucionConpesCatalog
{
    private const string THIRD_PARTY_NAME = "COALESCE(NULLIF(t.razonsocial, ''), CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, '')), '')";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Los ingresos SGP activos.
     *
     * @return list<array{code: string, name: string, label: string}>
     */
    public function incomes(): array
    {
        return array_map(fn (object $row): array => self::income($row), $this->db->table('tesoingresos')
            ->select('codigo', 'nombre', 'estado')->where('estado', 'S')->where('tipoIngreso', 'sgp')->orderBy('codigo')->get()->all());
    }

    /**
     * Un ingreso SGP activo por su código; null si no lo es.
     *
     * @return array{code: string, name: string, label: string}|null
     */
    public function findIncome(string $code): ?array
    {
        $row = $this->db->table('tesoingresos')->select('codigo', 'nombre', 'estado')
            ->where('codigo', $code)->where('estado', 'S')->where('tipoIngreso', 'sgp')->first();

        return $row === null ? null : self::income($row);
    }

    /**
     * Los centros de costo activos.
     *
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(fn (object $row): array => ['code' => (string) $row->id_cc, 'name' => (string) $row->nombre], $this->db->table('centrocosto')
            ->select('id_cc', 'nombre')->where('estado', 'S')->orderBy('id_cc')->get()->all());
    }

    public function isActiveCostCenter(string $code): bool
    {
        return $this->db->table('centrocosto')->where('id_cc', $code)->where('estado', 'S')->exists();
    }

    /**
     * El nombre del tercero; null si no existe.
     */
    public function thirdPartyName(string $document): ?string
    {
        $row = $this->db->table('terceros as t')->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')->where('t.cedulanit', $document)->first();

        return $row === null ? null : (string) $row->nombre;
    }

    /**
     * Las cuentas con que se causa el ingreso en la fecha.
     *
     * @return list<CuentaConpes>
     */
    public function accounts(string $income, string $date): array
    {
        $latestYear = $this->db->table('tesoingresos_det')->where('codigo', $income)->max('vigencia');
        if ($latestYear === null) {
            return [];
        }

        $accounts = [];
        foreach ($this->db->table('tesoingresos_det')->select('concepto', 'porcentaje')->where('codigo', $income)->where('vigencia', $latestYear)->orderBy('id_det')->get()->all() as $line) {
            $startsOn = $this->db->table('conceptoscontables_det')
                ->where('codigo', (string) $line->concepto)->where('modulo', '4')->where('tipo', 'C')
                ->where('fechainicial', '<=', $date)->where('cuenta', '!=', '')->max('fechainicial');
            if ($startsOn === null) {
                continue;
            }
            foreach ($this->db->table('conceptoscontables_det')->select('cuenta', 'debito', 'credito')
                ->where('estado', 'S')->where('modulo', '4')->where('codigo', (string) $line->concepto)->where('tipo', 'C')
                ->where('fechainicial', $startsOn)->orderBy('id_det')->get()->all() as $row) {
                $accounts[] = new CuentaConpes((string) $row->cuenta, (float) $line->porcentaje, $row->debito === 'S', $row->credito === 'S');
            }
        }

        return $accounts;
    }

    /**
     * @return array{code: string, name: string, label: string}
     */
    private static function income(object $row): array
    {
        return [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'label' => $row->codigo.' - '.$row->estado.' - '.$row->nombre,
        ];
    }
}
