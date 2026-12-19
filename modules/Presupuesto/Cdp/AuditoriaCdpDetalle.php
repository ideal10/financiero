<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;

/**
 * What a CDP looks like for the detail of its audit entries: the header of
 * each movement (the creation, 201, without a suffix; a reversal with its
 * movement type), its future years, and every budget line with its
 * movement. Recorders take it before and after an action.
 */
final readonly class AuditoriaCdpDetalle
{
    private const array FIELDS = [
        'fecha' => 'Fecha', 'valor' => 'Valor', 'saldo' => 'Saldo', 'estado' => 'Estado', 'solicita' => 'Solicita', 'objeto' => 'Objeto',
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
        $headers = $this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->orderBy('tipo_mov')->get();
        foreach ($headers as $header) {
            $suffix = (string) $header->tipo_mov === '201' ? '' : " ({$header->tipo_mov})";
            foreach (AuditSnapshot::fields($header, self::FIELDS) as $label => $value) {
                $fields[$label.$suffix] = $value;
            }
        }

        $agreement = $this->db->table('ccpetcdp_vigencias_futuras')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->first();
        if ($agreement !== null) {
            $fields['Acuerdo de vigencias futuras'] = trim($agreement->num_acuerdo.' '.$agreement->objeto);
            $fields['Vigencias futuras'] = implode('; ', array_map(
                static fn (array $line): string => implode(' ', $line),
                AuditSnapshot::lines(
                    $this->db->table('ccpetcdp_vigencias_futuras_det')->where('idccpetcdp_vigencia_futura', $agreement->id)->get(),
                    ['vigencia' => '', 'sector' => '', 'proyecto' => '', 'fuente' => '', 'valor' => ''],
                ),
            ));
        }

        return [
            'fields' => $fields,
            'lines' => AuditSnapshot::lines(
                $this->db->table('ccpetcdp_detalle')->where('vigencia', $fiscalYear)->where('consvigencia', $number)->orderBy('tipo_mov')->orderBy('id_cdpdetalle')->get(),
                self::LINES,
            ),
        ];
    }

    /**
     * The detail of a new CDP: everything it was saved with.
     */
    public function created(string $fiscalYear, int $number): AuditDetail
    {
        $saved = $this->snapshot($fiscalYear, $number);

        return new AuditDetail([...self::context($fiscalYear, $number), ...$saved['fields']], array_values(self::LINES), $saved['lines']);
    }

    /**
     * The detail of a change: what differs between two snapshots.
     *
     * @param  array{fields: array<string, string>, lines: list<list<string>>}  $before
     */
    public function changed(string $fiscalYear, int $number, array $before): AuditDetail
    {
        $after = $this->snapshot($fiscalYear, $number);

        return AuditDetail::changes(self::context($fiscalYear, $number), $before['fields'], $after['fields'], array_values(self::LINES), $before['lines'], $after['lines']);
    }

    /**
     * @return array<string, string>
     */
    private static function context(string $fiscalYear, int $number): array
    {
        return ['CDP' => "{$number} de {$fiscalYear}"];
    }
}
