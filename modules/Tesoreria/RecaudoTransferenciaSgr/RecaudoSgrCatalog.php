<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;

/**
 * Lo que se ofrece para llenar un recaudo por transferencia SGR.
 *
 * Se conserva a propósito, con su prueba: la "Fuente de recurso" es una fuente
 * de `tesomediodepago`, no un ingreso.
 *
 * Cambia a propósito (docs/es/tesoreria/recaudo-transferencia-sgr.md):
 * - se ofrecen todas las retenciones activas con una línea para el destino. La
 *   página vieja solo dejaba las que se pagan a terceros, que ya no guardan
 *   concepto de causación ni SGR: ninguna se podía contabilizar;
 * - los conceptos de una retención son los de sus líneas de ese destino y su
 *   cuenta, la vigente en la fecha y el centro de costo del recaudo. Antes, la
 *   primera línea, de cualquier destino, y la cuenta más vieja de cualquier
 *   centro de costo.
 */
final class RecaudoSgrCatalog
{
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Los centros de costo activos; el primero es el que se propone.
     *
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(
            fn (object $row): array => ['code' => (string) $row->id_cc, 'name' => (string) $row->nombre],
            $this->db->table('centrocosto')->select('id_cc', 'nombre')->where('estado', 'S')->orderBy('id_cc')->get()->all(),
        );
    }

    /**
     * Las cuentas bancarias activas cuyo titular y cuenta contable existen, por
     * cuenta contable.
     *
     * @return list<array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}>
     */
    public function bankAccounts(): array
    {
        return array_map(self::bankAccountFrom(...), $this->bankAccountQuery()->orderBy('b.cuenta')->get()->all());
    }

    /**
     * La cuenta bancaria activa con esa cuenta contable.
     *
     * @return array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}|null
     */
    public function bankAccount(string $account): ?array
    {
        $row = $this->bankAccountQuery()->where('b.cuenta', $account)->first();

        return $row === null ? null : self::bankAccountFrom($row);
    }

    /**
     * Las fuentes de recurso activas.
     *
     * @return list<array{code: string, name: string, account: string}>
     */
    public function sources(): array
    {
        return array_map(static fn (object $row): array => [
            'code' => (string) $row->id,
            'name' => (string) $row->nombre,
            'account' => (string) $row->cuentacontable,
        ], $this->db->table('tesomediodepago')->select('id', 'nombre', 'cuentacontable')->where('estado', 'S')->orderBy('id')->get()->all());
    }

    /**
     * Una fuente de recurso activa.
     *
     * @return array{code: string, name: string, account: string}|null
     */
    public function source(string $code): ?array
    {
        return array_column($this->sources(), null, 'code')[$code] ?? null;
    }

    /**
     * Las retenciones activas con una línea para el destino, por código.
     *
     * @return list<array{id: string, code: string, name: string}>
     */
    public function withholdings(string $destination): array
    {
        return array_map(fn (object $row): array => [
            'id' => (string) $row->id,
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
        ], $this->db->table('tesoretenciones as cab')
            ->join('tesoretenciones_det as det', 'det.codigo', '=', 'cab.codigo')
            ->select('cab.id', 'cab.codigo', 'cab.nombre')->distinct()
            ->where('cab.estado', 'S')->where('det.destino', $destination)
            ->orderBy('cab.codigo')->orderBy('cab.id')->get()->all());
    }

    /**
     * La parametrización de una retención que se ofrece para el
     * destino, solo con las líneas de ese destino; null si no la ofrece.
     */
    public function withholding(string $id, string $destination): ?RetencionDefinicion
    {
        if (! in_array($id, array_column($this->withholdings($destination), 'id'), true)) {
            return null;
        }
        $definition = RetencionDefiniciones::forConnection($this->db)->byId($id);

        return $definition === null ? null : new RetencionDefinicion(
            $definition->id,
            $definition->code,
            $definition->name,
            $definition->type,
            $definition->status,
            $definition->thirdParties,
            $definition->value,
            array_values(array_filter($definition->lines, static fn (RetencionDefinicionLinea $line): bool => $line->destination === $destination)),
        );
    }

    /**
     * Las cuentas de los conceptos de una retención.
     */
    public function conceptAccounts(): CuentasConcepto
    {
        return CuentasConcepto::forConnection($this->db);
    }

    /**
     * El nombre del contribuyente; '' si el documento no es de un tercero.
     */
    public function thirdPartyName(string $document): string
    {
        return (string) ($this->db->table('terceros as t')->where('t.cedulanit', $document)->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')->value('nombre') ?? '');
    }

    private function bankAccountQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->join('cuentasnicsp as n', 'n.cuenta', '=', 'b.cuenta')
            ->join('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->selectRaw('b.ncuentaban, b.cuenta, b.tercero, b.tipo, n.nombre, MAX(t.razonsocial) AS razonsocial')
            ->groupBy('b.cuenta', 'b.ncuentaban', 'b.tercero', 'b.tipo', 'n.nombre')
            ->where('b.estado', 'S');
    }

    /**
     * @return array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}
     */
    private static function bankAccountFrom(object $row): array
    {
        return [
            'number' => (string) $row->ncuentaban,
            'account' => (string) $row->cuenta,
            'account_name' => (string) $row->nombre,
            'holder' => (string) $row->tercero,
            'holder_name' => (string) $row->razonsocial,
            'type' => (string) $row->tipo,
        ];
    }
}
