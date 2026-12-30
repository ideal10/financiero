<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;

/**
 * El tipo de vinculación de los contratos laborales y el detalle de su auditoría. Lo
 * demás del contrato lo guarda todavía ContratosLaboralesModel.
 */
final class ContratoRepository
{
    private const array CONTRATO = [
        'tercero' => 'Tercero', 'tipo' => 'Tipo de contrato', 'tipo_vinculacion' => 'Tipo de vinculación', 'periodo' => 'Periodo de pago', 'fecha_inicial' => 'Fecha de ingreso',
        'fecha_final' => 'Fecha de terminación', 'automatico' => 'Renovación automática', 'cargo_id' => 'Cargo', 'banco' => 'Banco', 'cuenta' => 'Cuenta bancaria', 'estado' => 'Estado',
    ];

    private const array PRESUPUESTO = [
        'vinculacion' => 'Vinculación en presupuesto', 'ptto_salario' => 'Presupuesto salarios', 'ptto_pago' => 'Presupuesto otros pagos', 'ptto_para' => 'Presupuesto parafiscales', 'unidad_id' => 'Unidad ejecutora',
        'seccion_id' => 'Sección presupuestal', 'cc_id' => 'Centro de costo', 'fuente' => 'Fuente', 'id_bpin' => 'Proyecto', 'indicador' => 'Indicador', 'meta' => 'Meta',
    ];

    private const array SEGURIDAD = [
        'tercero_eps' => 'EPS', 'fecha_eps' => 'Fecha EPS', 'tercero_arl' => 'ARL', 'fecha_arl' => 'Fecha ARL', 'tercero_afp' => 'AFP', 'fecha_afp' => 'Fecha AFP', 'tercero_fondo' => 'Fondo de cesantías',
        'fecha_fondo' => 'Fecha fondo de cesantías', 'cesantias' => 'Pago de cesantías', 'riesgo_id' => 'Nivel de riesgo', 'salud' => 'Salud del empleado', 'pension' => 'Pensión del empleado',
    ];

    private const array FORMA_PAGO = ['unidad' => 'Unidad', 'seccion' => 'Sección', 'centro' => 'Centro de costo', 'porcentaje' => 'Porcentaje'];

    /** Como guarda el modelo un contrato sin fecha de terminación. */
    private const string SIN_FECHA = '0000-00-00 00:00:00';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Si la base ya tiene la columna del tipo de vinculación. La agrega una migración que
     * corre al abrir la página de ingreso: a quien ya había entrado le falta.
     */
    public function actualizada(): bool
    {
        return $this->db->getSchemaBuilder()->hasColumn('hum_contratos', 'tipo_vinculacion');
    }

    /**
     * @return int cuántos contratos activos o renovados siguen por definir
     */
    public function porDefinir(): int
    {
        return $this->db->table('hum_contratos')->where('tipo_vinculacion', '')->whereIn('estado', ['ACTIVO', 'RENOVADO'])->count();
    }

    /**
     * Guarda el tipo de vinculación con el tipo de contrato y la fecha de terminación que le
     * corresponden. En un contrato renovado esos dos son de la renovación y no se tocan aquí.
     *
     * @param  string  $tipo  lo que manda el formulario
     * @param  array{tipo: int, terminacion: string}|null  $contrato  lo que se escogió; null deja lo guardado
     *
     * @throws InvalidContrato si el contrato no existe o algo no va con la vinculación
     */
    public function guardarVinculacion(int $id, string $tipo, ?array $contrato = null): TipoVinculacion
    {
        $fila = $this->db->table('hum_contratos')->where('id', $id)->first(['tipo', 'fecha_inicial', 'fecha_final', 'estado']) ?? throw new InvalidContrato('El contrato no existe.');
        $vinculacion = TipoVinculacion::leer($tipo);
        $cambios = ['tipo_vinculacion' => $vinculacion->value];
        if ($vinculacion !== TipoVinculacion::PorDefinir && $fila->estado !== 'RENOVADO') {
            $duracion = DuracionContrato::leer(
                $vinculacion,
                $contrato['tipo'] ?? (int) $fila->tipo,
                substr((string) $fila->fecha_inicial, 0, 10),
                $contrato['terminacion'] ?? substr((string) $fila->fecha_final, 0, 10),
                (int) $fila->tipo,
            );
            $cambios += ['tipo' => $duracion->tipo->value, 'fecha_final' => $duracion->terminacion ?? self::SIN_FECHA];
        }
        $this->db->table('hum_contratos')->where('id', $id)->update($cambios);

        return $vinculacion;
    }

    /** @return array<int, string> el tipo de vinculación de cada contrato; vacío si la base no lo tiene todavía */
    public function vinculaciones(): array
    {
        return $this->actualizada() ? $this->db->table('hum_contratos')->pluck('tipo_vinculacion', 'id')->all() : [];
    }

    /** El tipo de contrato para mostrar, según la vinculación guardada. */
    public function contrato(int $id): TipoContrato
    {
        $fila = $this->db->table('hum_contratos')->where('id', $id)->first(['tipo', 'tipo_vinculacion']);

        return $fila === null ? TipoContrato::NoAplica : (TipoVinculacion::tryFrom($fila->tipo_vinculacion) ?? TipoVinculacion::PorDefinir)->contrato((int) $fila->tipo);
    }

    /**
     * El tipo de contrato y la terminación de una renovación, con la vinculación del contrato que
     * se renueva. Si está por definir devuelve null: se guarda lo que se escogió.
     *
     * @throws InvalidContrato
     */
    public function renovacion(int $id, int $tipo, string $ingreso, string $terminacion): ?DuracionContrato
    {
        $fila = $this->db->table('hum_contratos')->where('id', $id)->first(['tipo', 'tipo_vinculacion']) ?? throw new InvalidContrato('El contrato no existe.');
        $vinculacion = TipoVinculacion::leer((string) $fila->tipo_vinculacion);

        return $vinculacion === TipoVinculacion::PorDefinir ? null : DuracionContrato::leer($vinculacion, $tipo, $ingreso, $terminacion, (int) $fila->tipo);
    }

    /**
     * Cómo está guardado ahora. Se toma antes de cambiarlo, para auditar(). El modelo
     * agrega un renglón de presupuesto y otro de seguridad en cada guardado: vale el último.
     *
     * @return array{campos: array<string, string>, lineas: list<list<string>>}
     */
    public function foto(int $id): array
    {
        $contrato = (array) $this->db->table('hum_contratos')->where('id', $id)->first(array_keys(self::CONTRATO));
        $vinculacion = TipoVinculacion::tryFrom($contrato['tipo_vinculacion'] ?? '');
        $contrato['tipo'] = $vinculacion?->contrato((int) ($contrato['tipo'] ?? 0))->nombre();
        $contrato['tipo_vinculacion'] = $vinculacion?->nombre();
        if (str_starts_with((string) ($contrato['fecha_final'] ?? ''), '0000')) {
            $contrato['fecha_final'] = null;
        }
        $ultimo = fn (string $tabla, array $campos): array => AuditSnapshot::fields($this->db->table($tabla)->where('contrato_id', $id)->orderByDesc('id')->first(array_keys($campos)), $campos);

        return [
            'campos' => AuditSnapshot::fields($contrato, self::CONTRATO) + $ultimo('hum_contratos_ptto', self::PRESUPUESTO) + $ultimo('hum_contratos_seguridad', self::SEGURIDAD),
            'lineas' => AuditSnapshot::lines($this->db->table('hum_contratos_ptto_pagos')->where('contrato_id', $id)->where('estado', 'S')->orderBy('id')->get(array_keys(self::FORMA_PAGO)), self::FORMA_PAGO),
        ];
    }

    /**
     * El detalle de la auditoría: todo si es nuevo, o solo lo que cambió.
     *
     * @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes  de foto(); null si se acaba de crear
     */
    public function auditar(int $id, ?array $antes = null): AuditDetail
    {
        $ahora = $this->foto($id);
        $columnas = array_values(self::FORMA_PAGO);
        if ($antes === null) {
            return new AuditDetail($ahora['campos'], $columnas, $ahora['lineas']);
        }

        return AuditDetail::changes(['Tercero' => $antes['campos']['Tercero']], $antes['campos'], $ahora['campos'], $columnas, $antes['lineas'], $ahora['lineas']);
    }
}
