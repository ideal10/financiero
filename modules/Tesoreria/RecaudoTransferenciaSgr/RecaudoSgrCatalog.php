<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * What the SGR transfer collection screen reads to be filled in, as
 * teso-recaudotransferenciasgr.php and its pickers read it
 * (cuentasbancarias-ventana02.php with tipoc=D, ingresosgral-ventana02.php,
 * tercerosgral-ventana01.php and the withholding list of the second tab).
 *
 * Kept on purpose, each with a test: the "Fuente de recurso" is a payment
 * source of `tesomediodepago`, not an income; the withholdings offered are
 * the active ones paid to third parties (`terceros` = 1) with a detail row
 * of the collection's destination; a withholding's accounting concepts come
 * from its first detail row whatever its destination; and the account of a
 * concept is the one with the EARLIEST start date before the collection's
 * date (strictly before, `fechainicial < fecha ORDER BY fechainicial ASC`),
 * for any cost center.
 */
final class RecaudoSgrCatalog
{
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The number the next collection would take (the legacy screen showed it
     * when it opened); the saved one is taken when it is saved.
     */
    public function nextNumber(): int
    {
        return (int) $this->db->table('tesorecaudotransferenciasgr')->max('id_recaudo') + 1;
    }

    /**
     * The active cost centers; the first one is the screen's default, as the
     * legacy select had no empty option.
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
     * The bank account picker: the active accounts whose holder and
     * accounting account exist, by accounting account and holder.
     *
     * @return list<array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        $query = $this->bankAccountQuery()->orderBy('n.cuenta')->orderBy('t.cedulanit');
        if (trim($term) !== '') {
            $query->whereRaw("CONCAT_WS(' ', b.tercero, t.razonsocial, n.nombre, b.ncuentaban) LIKE ?", ['%'.trim($term).'%']);
        }

        return array_map(fn (object $row): array => self::bankAccountFrom($row), $query->get()->all());
    }

    /**
     * The picker's account with that number at the bank.
     *
     * @return array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string}|null
     */
    public function bankAccount(string $number): ?array
    {
        $row = $this->bankAccountQuery()->where('b.ncuentaban', $number)->orderBy('n.cuenta')->orderBy('t.cedulanit')->first();

        return $row === null ? null : self::bankAccountFrom($row);
    }

    /**
     * The "Fuente de recurso" picker: the active payment sources whose name
     * or code holds the term.
     *
     * @return list<array{code: string, name: string, account: string}>
     */
    public function sources(string $term = ''): array
    {
        $query = $this->db->table('tesomediodepago')->select('id', 'nombre', 'cuentacontable')->where('estado', 'S')->orderBy('id');
        if (trim($term) !== '') {
            $query->whereRaw("CONCAT_WS(' ', nombre, id) LIKE ?", ['%'.trim($term).'%']);
        }

        return array_map(fn (object $row): array => [
            'code' => (string) $row->id,
            'name' => (string) $row->nombre,
            'account' => (string) $row->cuentacontable,
        ], $query->get()->all());
    }

    /**
     * An active payment source.
     *
     * @return array{code: string, name: string, account: string}|null
     */
    public function source(string $code): ?array
    {
        foreach ($this->sources() as $source) {
            if ($source['code'] === $code) {
                return $source;
            }
        }

        return null;
    }

    /**
     * The withholdings the second tab offers for a destination, by code.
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
            ->where('cab.estado', 'S')->where('det.destino', $destination)->where('cab.terceros', '1')
            ->orderBy('cab.codigo')->orderBy('cab.id')->get()->all());
    }

    /**
     * A withholding the tab offers for the destination, with the accounting
     * concepts of its first detail row: `conceptocausa` (RE) and
     * `conceptosgr` (SR).
     *
     * @return array{id: string, label: string, cause_concept: string, sgr_concept: string}|null
     */
    public function withholding(string $id, string $destination): ?array
    {
        $offered = array_values(array_filter($this->withholdings($destination), fn (array $row): bool => $row['id'] === $id));
        if ($offered === []) {
            return null;
        }
        $detail = $this->db->table('tesoretenciones_det as det')
            ->join('tesoretenciones as cab', 'cab.codigo', '=', 'det.codigo')
            ->select('det.conceptocausa', 'det.conceptosgr')
            ->where('cab.id', $id)->orderBy('det.id')->first();

        return [
            'id' => $id,
            'label' => $offered[0]['code'].' - '.$offered[0]['name'],
            'cause_concept' => (string) ($detail->conceptocausa ?? ''),
            'sgr_concept' => (string) ($detail->conceptosgr ?? ''),
        ];
    }

    /**
     * The account of a module 4 accounting concept of that type for a
     * collection of that date: of its rows with an account that start
     * strictly before the date, the earliest. '' when there is none.
     */
    public function conceptAccount(string $concept, string $type, string $date): string
    {
        return (string) ($this->db->table('conceptoscontables_det')
            ->where('codigo', $concept)->where('modulo', '4')->where('tipo', $type)
            ->where('fechainicial', '<', $date)->where('cuenta', '!=', '')
            ->orderBy('fechainicial')->orderBy('id_det')->value('cuenta') ?? '');
    }

    /**
     * The contributor's name ('' when the document is not a third party).
     */
    public function thirdPartyName(string $document): string
    {
        return (string) ($this->db->table('terceros as t')->where('t.cedulanit', $document)->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')->value('nombre') ?? '');
    }

    private function bankAccountQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->join('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->join('cuentasnicsp as n', 'n.cuenta', '=', 'b.cuenta')
            ->select('b.ncuentaban', 'b.cuenta', 'b.tercero', 'b.tipo', 'n.nombre', 't.razonsocial')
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
