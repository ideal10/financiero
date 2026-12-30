<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;

/**
 * El tipo de vinculación de los contratos laborales, de qué renglón se lee cada uno y el
 * detalle de su auditoría. Los crea y los edita ContratoRecorder.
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

    private const array DOCUMENTO = ['jornada' => 'Jornada laboral', 'empleador' => 'Obligaciones del empleador', 'trabajador' => 'Obligaciones del trabajador', 'clausulas' => 'Cláusulas', 'anexo' => 'Contrato firmado'];

    /** Como se guarda una fecha que no hay: las columnas no admiten nulos. */
    public const string SIN_FECHA = '0000-00-00 00:00:00';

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
     * El renglón que rige un contrato: el suyo o, si se renovó, el de su última renovación. Es el
     * mismo que lee la nómina. Un terminado pudo no renovarse nunca: vale el inicial.
     *
     * @return array{tabla: string, id: int, anexo: string, documento: int, fila: object}|null
     *     anexo y documento, con los que se guarda su contrato firmado en hum_contratos_anexos
     */
    public function vigente(int $id): ?array
    {
        $contrato = $this->db->table('hum_contratos')->where('id', $id)->first();
        if ($contrato === null) {
            return null;
        }
        $renovacion = $contrato->estado === 'ACTIVO' ? null : $this->db->table('hum_contratos_renovacion AS r')->join('hum_contratos_novedades AS n', 'n.id', '=', 'r.novedad_id')
            ->where('n.contrato_id', $id)->orderByDesc('n.id')->orderByDesc('r.id')->first('r.*');

        return $renovacion === null
            ? ['tabla' => 'hum_contratos', 'id' => $id, 'anexo' => 'CONTRATO', 'documento' => $id, 'fila' => $contrato]
            : ['tabla' => 'hum_contratos_renovacion', 'id' => (int) $renovacion->id, 'anexo' => 'RENOVADO', 'documento' => (int) $renovacion->novedad_id, 'fila' => $renovacion];
    }

    /**
     * Cómo está guardado ahora. Se toma antes de cambiarlo, para auditar(). Presupuesto y
     * seguridad guardan un renglón por cambio: vale el último.
     *
     * @return array{campos: array<string, string>, lineas: list<list<string>>}
     */
    public function foto(int $id): array
    {
        $guardado = (array) $this->db->table('hum_contratos')->where('id', $id)->first();
        $vigente = $this->vigente($id);
        $contrato = array_intersect_key((array) ($vigente['fila'] ?? []), array_flip(['tipo', 'periodo', 'fecha_inicial', 'fecha_final', 'cargo_id', 'banco', 'cuenta'])) + $guardado;
        $vinculacion = TipoVinculacion::tryFrom($contrato['tipo_vinculacion'] ?? '');
        $contrato['tipo'] = $vinculacion?->contrato((int) ($contrato['tipo'] ?? 0))->nombre();
        $contrato['tipo_vinculacion'] = $vinculacion?->nombre();
        foreach (['fecha_inicial', 'fecha_final'] as $campo) {
            $contrato[$campo] = self::fecha($contrato[$campo] ?? null);
        }
        $documento = DocumentoTrabajo::fromJson((string) ($vigente['fila']->jornada ?? ''), (string) ($vigente['fila']->contrato ?? ''));
        $seguridad = (array) $this->db->table('hum_contratos_seguridad')->where('contrato_id', $id)->orderByDesc('id')->first(array_keys(self::SEGURIDAD));
        foreach (array_filter(array_keys(self::SEGURIDAD), static fn (string $campo): bool => str_starts_with($campo, 'fecha_')) as $campo) {
            $seguridad[$campo] = self::fecha($seguridad[$campo] ?? null);
        }

        return [
            'campos' => AuditSnapshot::fields($contrato, self::CONTRATO)
                + AuditSnapshot::fields($this->db->table('hum_contratos_ptto')->where('contrato_id', $id)->orderByDesc('id')->first(array_keys(self::PRESUPUESTO)), self::PRESUPUESTO)
                + AuditSnapshot::fields($seguridad, self::SEGURIDAD)
                + AuditSnapshot::fields($documento->estaVacio() ? [] : [
                    'jornada' => implode('; ', $documento->horarios()),
                    'empleador' => implode(' ', $documento->empleador),
                    'trabajador' => implode(' ', $documento->trabajador),
                    'clausulas' => implode(' ', array_map(static fn (array $clausula): string => trim(implode(' ', $clausula)), $documento->clausulas)),
                ], array_diff_key(self::DOCUMENTO, ['anexo' => '']))
                + [self::DOCUMENTO['anexo'] => $vigente === null ? '' : $this->anexo($vigente)],
            'lineas' => AuditSnapshot::lines($this->db->table('hum_contratos_ptto_pagos')->where('contrato_id', $id)->where('estado', 'S')->orderBy('id')->get(array_keys(self::FORMA_PAGO)), self::FORMA_PAGO),
        ];
    }

    /**
     * El archivo del contrato firmado, sin su carpeta; vacío si no tiene.
     *
     * @param  array{anexo: string, documento: int, ...}  $vigente  de vigente()
     */
    public function anexo(array $vigente): string
    {
        return (string) $this->db->table('hum_contratos_anexos')->where('tipo', $vigente['anexo'])->where('documento_id', $vigente['documento'])->orderByDesc('id')->value('ruta');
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

    /** Y-m-d, o null si no hay: SIN_FECHA o nada. */
    public static function fecha(mixed $valor): ?string
    {
        $fecha = substr((string) $valor, 0, 10);

        return $fecha === '' || str_starts_with($fecha, '0000') ? null : $fecha;
    }
}
