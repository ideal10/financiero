<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;

/**
 * What an RP looks like for the detail of its audit entries: the header of
 * each movement (the creation, 201, without a suffix; a reversal with its
 * movement type), its bank account and every budget line with its
 * movement. Recorders take it before and after an action.
 */
final readonly class AuditoriaRpDetalle
{
    private const array FIELDS = [
        'fecha' => 'Fecha', 'idcdp' => 'CDP', 'tercero' => 'Tercero', 'valor' => 'Valor', 'saldo' => 'Saldo', 'estado' => 'Estado',
        'contrato' => 'Contrato', 'supervisor' => 'Supervisor', 'detalle' => 'Objeto',
    ];

    private const array LINES = [
        'tipo_mov' => 'Mov.', 'seccion_presupuestal' => 'Dependencia', 'medio_pago' => 'Medio de pago', 'codigo_vigenciag' => 'Vig. gasto',
        'bpim' => 'Proyecto', 'indicador_producto' => 'Programático', 'cuenta' => 'Cuenta', 'fuente' => 'Fuente',
        'productoservicio' => 'CPC', 'valor' => 'Valor',
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    public function snapshot(string $fiscalYear, int $number): array
    {
        $fields = [];
        foreach ($this->db->table('ccpetrp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->orderBy('tipo_mov')->get() as $header) {
            $suffix = (string) $header->tipo_mov === '201' ? '' : " ({$header->tipo_mov})";
            foreach (AuditSnapshot::fields($header, self::FIELDS) as $label => $value) {
                $fields[$label.$suffix] = $value;
            }
        }
        $banks = $this->db->table('ccpetrp_banco')->where('vigencia', $fiscalYear)->where('consvigencia', (string) $number)->pluck('banco')->map(fn ($bank): string => trim((string) $bank))->all();
        $fields['Cuenta bancaria'] = implode(', ', array_values(array_unique(array_filter($banks, static fn (string $bank): bool => $bank !== ''))));

        return [
            'fields' => $fields,
            'lines' => AuditSnapshot::lines(
                $this->db->table('ccpetrp_detalle')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->orderBy('tipo_mov')->orderBy('id_cdpdetalle')->get(),
                self::LINES,
            ),
        ];
    }

    /**
     * The detail of a new RP: everything it was saved with.
     */
    public function created(string $fiscalYear, int $number): AuditDetail
    {
        $saved = $this->snapshot($fiscalYear, $number);

        return new AuditDetail(['RP' => "{$number} de {$fiscalYear}", ...$saved['fields']], array_values(self::LINES), $saved['lines']);
    }

    /**
     * The detail of a change: what differs between two snapshots.
     *
     * @param  array{fields: array<string, string>, lines: list<list<string>>}  $before
     */
    public function changed(string $fiscalYear, int $number, array $before): AuditDetail
    {
        $after = $this->snapshot($fiscalYear, $number);

        return AuditDetail::changes(['RP' => "{$number} de {$fiscalYear}"], $before['fields'], $after['fields'], array_values(self::LINES), $before['lines'], $after['lines']);
    }
}
