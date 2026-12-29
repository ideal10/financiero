<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\DigitoVerificacion;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Reads what the certificate of income and withholdings needs. Replaces the
 * queries of contabilidad_vue/certificado_220 and certificado_220_1001.
 *
 * Kept from the legacy screens: only the third parties that exist in `terceros`
 * are offered. Health and pension come from the approved payrolls of the run's
 * year (state P), the ones the 2276 workbook adds.
 */
final class CertificadoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The entity, as `configbasica` has it. The check digit is worked out from
     * the NIT: the legacy screen printed `sigla`, which holds the entity's acronym.
     *
     * @return array{nit: string, dv: string, razonsocial: string, depto: string, mnpio: string}
     */
    public function retenedor(): array
    {
        $row = $this->db->table('configbasica')->where('estado', 'S')->first();
        $text = static fn (string $column): string => (string) ($row->{$column} ?? '');

        return ['nit' => $text('nit'), 'dv' => (string) DigitoVerificacion::of(trim($text('nit'))), 'razonsocial' => $text('razonsocial'), 'depto' => $text('depto'), 'mnpio' => $text('mnpio')];
    }

    /**
     * The saved runs, newest first.
     *
     * @return list<array{id: string, vigencia: string, descripcion: string}>
     */
    public function exogenas(OrigenCertificado $origin): array
    {
        return array_map(
            static fn (object $row): array => ['id' => (string) $row->id_exo, 'vigencia' => (string) $row->vigencia, 'descripcion' => (string) $row->descripcion],
            $this->db->table($origin->headerTable())->where('estado', 'S')->orderByDesc('id_exo')->get(['id_exo', 'vigencia', 'descripcion'])->all(),
        );
    }

    /**
     * @return array{id: string, vigencia: string, descripcion: string}
     *
     * @throws InvalidCertificado
     */
    public function exogena(OrigenCertificado $origin, string $id): array
    {
        foreach ($this->exogenas($origin) as $run) {
            if ($run['id'] === $id) {
                return $run;
            }
        }

        throw new InvalidCertificado('Escoja la exógena.');
    }

    /**
     * What each third party of the run got by concept, in the legacy order.
     *
     * @return list<array{concepto: string, documento: string, nombre: string, tipo_documento: string, primer_apellido: string, segundo_apellido: string, primer_nombre: string, segundo_nombre: string, valor: string}>
     */
    public function sumas(OrigenCertificado $origin, string $id): array
    {
        $rows = $this->db->select(
            'SELECT det.concepto, det.tercero AS documento, t.tipodoc AS tipo_documento, t.apellido1 AS primer_apellido,
                t.apellido2 AS segundo_apellido, t.nombre1 AS primer_nombre, t.nombre2 AS segundo_nombre,
                CAST(SUM(det.valor) AS CHAR) AS valor, '.TerceroRecord::nameSql('t').' AS nombre
            FROM '.$origin->detailTable().' det
            INNER JOIN terceros t ON t.cedulanit = det.tercero
            WHERE det.id_exo = ?
            GROUP BY det.tercero, det.concepto',
            [$id],
        );

        return array_map(static fn (object $row): array => array_map(static fn (mixed $value): string => (string) $value, (array) $row), $rows);
    }

    /**
     * The columns of the certificate, in the order it numbers them: the
     * internal codes of the 2276; for the 1001, the concepts of the run, "Otros
     * pagos" and the internal codes of its three digit concepts.
     *
     * @param  list<string>  $concepts  the concepts of the whole run
     * @return list<array{codigo: string, nombre: string}>
     */
    public function columnas(OrigenCertificado $origin, array $concepts): array
    {
        $codes = $this->db->table('contcodigosinternos')->where('estado', 'S');
        if ($origin === OrigenCertificado::Formato2276) {
            return $this->columns($codes->get(['codigo', 'nombre'])->all());
        }

        $concepts = array_values(array_unique(array_filter($concepts, static fn (string $concept): bool => $concept !== '' && $concept !== '0')));
        $internal = array_values(array_filter($concepts, static fn (string $concept): bool => strlen($concept) === 3));
        $columns = $concepts === [] ? [] : $this->columns(
            $this->db->table('contexogenaconceptos')->where('estado', 'S')->where('formato', $origin->formato())->whereIn('codigo', $concepts)->get(['codigo', 'nombre'])->all(),
        );
        $columns[] = ['codigo' => '2276', 'nombre' => 'Otros pagos'];

        return $internal === [] ? $columns : [...$columns, ...$this->columns($codes->whereIn('codigo', $internal)->get(['codigo', 'nombre'])->all())];
    }

    /**
     * The worker's contributions of the year, from the payroll.
     *
     * @return array{salud: string|null, pension: string|null}
     */
    public function aportes(string $vigencia, string $documento): array
    {
        $row = $this->db->selectOne(
            'SELECT CAST(SUM(det.salud) AS CHAR) AS salud, CAST(SUM(det.pension) + SUM(det.fondosolid) AS CHAR) AS pension
            FROM humnomina_det det
            INNER JOIN humnomina cab ON cab.id_nom = det.id_nom AND cab.vigencia = ? AND cab.estado = \'P\'
            WHERE det.cedulanit = ?',
            [$vigencia, $documento],
        );

        return ['salud' => $row?->salud, 'pension' => $row?->pension];
    }

    /**
     * @param  array<int, object>  $rows
     * @return list<array{codigo: string, nombre: string}>
     */
    private function columns(array $rows): array
    {
        return array_values(array_map(static fn (object $row): array => ['codigo' => (string) $row->codigo, 'nombre' => (string) $row->nombre], $rows));
    }
}
