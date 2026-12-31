<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Guarda la retención de una preliquidación y le cambia el estado, en una
 * transacción con su auditoría. La liquidación lee `valorretencion` y
 * `tipopago` de las activas (NovedadModel::selectNovedad()).
 */
final readonly class RetencionRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Retenciones de nómina';

    private const string CABECERA = 'hum_retencionesfun_cab';

    private const string DETALLE = 'hum_retencionesfun';

    private const array COLUMNAS = ['Documento', 'Empleado', 'Procedimiento', 'Dependientes', 'Vivienda', 'Medicina', 'Calculada', 'Retención', 'Se descuenta de'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int  $id  cero si es nueva
     * @param  list<FilaRetencion>  $filas  lo que calcula el servidor
     * @param  list<array<string, mixed>>  $entradas  de cada empleado: documento, calculada (la que vio el usuario), retencion y tipo_pago
     * @param  string  $tipoRetencion  el código en `tesoretenciones`
     * @return int el número
     *
     * @throws InvalidRetencion
     */
    public function guardar(int $id, int $novedad, string $fecha, string $tipoRetencion, array $filas, array $entradas, AuditContext $auditoria): int
    {
        $partes = explode('-', $fecha);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha) !== 1 || ! checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])) {
            throw new InvalidRetencion('Escriba la fecha.', 'fecha');
        }
        $detalle = $this->detalle($filas, $entradas);

        return $this->db->transaction(function () use ($id, $novedad, $fecha, $tipoRetencion, $detalle, $auditoria): int {
            $preliquidacion = $this->sinLiquidar($novedad);
            $this->sinOtraActiva($novedad, $id);

            $total = array_sum(array_column($detalle, 'valorretencion'));
            $cabecera = ['Preliquidación' => $novedad.' - '.$preliquidacion->descripcion];
            if ($id === 0) {
                $id = $this->db->table(self::CABECERA)->insertGetId(['novedad_id' => $novedad, 'total' => $total, 'fecha' => $fecha, 'tipo_retencion' => $tipoRetencion]);
                $this->insertar($id, $detalle, $fecha, $preliquidacion, $tipoRetencion);
                $conValor = array_values(array_filter($detalle, static fn (array $fila): bool => $fila['valorretencion'] > 0 || $fila['valor_calculado'] > 0));
                $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(
                    $cabecera + ['Fecha' => $fecha, 'Empleados' => (string) count($detalle), 'Total retenido' => AuditDetail::amount($total)],
                    $conValor === [] ? [] : self::COLUMNAS,
                    array_map($this->linea(...), $conValor),
                ));

                return $id;
            }

            $antes = $this->editable($id);
            if ((int) $antes->novedad_id !== $novedad) {
                throw new InvalidRetencion('La retención es de otra preliquidación.');
            }
            $filasAntes = $this->db->table(self::DETALLE)->where('cc', $id)->orderBy('id')->get()->map(static fn (object $fila): array => (array) $fila)->all();
            $this->db->table(self::CABECERA)->where('id', $id)->update(['total' => $total, 'fecha' => $fecha]);
            $this->db->table(self::DETALLE)->where('cc', $id)->delete();
            $this->insertar($id, $detalle, $fecha, $preliquidacion, $tipoRetencion);
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes(
                $cabecera,
                ['Fecha' => (string) $antes->fecha, 'Total retenido' => AuditDetail::amount((float) $antes->total)],
                ['Fecha' => $fecha, 'Total retenido' => AuditDetail::amount($total)],
                self::COLUMNAS,
                array_map($this->linea(...), $filasAntes),
                array_map($this->linea(...), $detalle),
            ));

            return $id;
        });
    }

    /** @throws InvalidRetencion */
    public function cambiarEstado(int $id, bool $activa, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activa, $auditoria): void {
            $retencion = $this->db->table(self::CABECERA)->where('id', $id)->lockForUpdate()->first();
            if ($retencion === null) {
                throw new InvalidRetencion("La retención {$id} no existe.");
            }
            if ((int) $retencion->id_nom > 0) {
                throw new InvalidRetencion('No se puede cambiar: ya está en una liquidación.');
            }
            if (($retencion->estado === 'S') === $activa) {
                throw new InvalidRetencion('La retención ya estaba '.($activa ? 'activa.' : 'anulada.'));
            }
            if ($activa) {
                $this->sinLiquidar((int) $retencion->novedad_id);
                $this->sinOtraActiva((int) $retencion->novedad_id, $id);
            }
            $this->db->table(self::CABECERA)->where('id', $id)->update(['estado' => $activa ? 'S' : 'N']);
            $this->auditar($auditoria, $activa ? AuditAction::Edit : AuditAction::Annul, $id, AuditDetail::changes(
                ['Preliquidación' => (string) $retencion->novedad_id, 'Total retenido' => AuditDetail::amount((float) $retencion->total)],
                ['Estado' => $activa ? 'Anulada' : 'Activa'],
                ['Estado' => $activa ? 'Activa' : 'Anulada'],
            ));
        });
    }

    /** La preliquidación, si todavía se le puede restar una retención. */
    private function sinLiquidar(int $novedad): object
    {
        $preliquidacion = $this->db->table('hum_novedadespagos_cab')->where('id', $novedad)->lockForUpdate()->first();
        if ($preliquidacion === null || $preliquidacion->estado !== 'S' || (int) $preliquidacion->prenomina !== 0) {
            throw new InvalidRetencion("La preliquidación {$novedad} ya se liquidó o se anuló.", 'preliquidacion');
        }

        return $preliquidacion;
    }

    /** Con dos activas la liquidación descontaría las dos. */
    private function sinOtraActiva(int $novedad, int $id): void
    {
        $otra = $this->db->table(self::CABECERA)->where('novedad_id', $novedad)->where('estado', 'S')->where('id', '<>', $id)->value('id');
        if ($otra !== null) {
            throw new InvalidRetencion("La preliquidación ya tiene la retención {$otra}. Edítela, o anúlela para hacer otra.", 'preliquidacion');
        }
    }

    private function editable(int $id): object
    {
        $retencion = $this->db->table(self::CABECERA)->where('id', $id)->lockForUpdate()->first();
        if ($retencion === null || $retencion->estado !== 'S' || (int) $retencion->id_nom > 0) {
            throw new InvalidRetencion('No se puede modificar: está anulada o ya se liquidó.');
        }

        return $retencion;
    }

    /**
     * @param  list<FilaRetencion>  $filas
     * @param  list<array<string, mixed>>  $entradas
     * @return list<array<string, mixed>> por columna de `hum_retencionesfun`
     */
    private function detalle(array $filas, array $entradas): array
    {
        $digitadas = [];
        foreach ($entradas as $entrada) {
            $digitadas['d'.($entrada['documento'] ?? '')] = $entrada;
        }
        $detalle = [];
        foreach ($filas as $fila) {
            $entrada = $digitadas['d'.$fila->documento] ?? null;
            if ($entrada === null || (int) ($entrada['calculada'] ?? -1) !== $fila->calculada || count($digitadas) !== count($filas)) {
                throw new InvalidRetencion('La nómina cambió desde que la abrió y se calculó otra vez. Revise los valores y guarde de nuevo.');
            }
            $valor = round(OpcionesRetencion::valor($entrada['retencion'] ?? '', "La retención de {$fila->nombre}"));
            $tipo = (string) ($entrada['tipo_pago'] ?? '');
            if ($valor > $fila->recibido) {
                throw new InvalidRetencion("La retención de {$fila->nombre} es mayor que lo que recibe en esta preliquidación.", 'filas');
            }
            if ($valor > 0 && ! in_array($tipo, array_column($fila->variables, 'codigo'), true)) {
                throw new InvalidRetencion("Escoja de qué pago se le descuenta la retención a {$fila->nombre}.", 'filas');
            }
            $deducciones = $fila->opciones->deducciones;
            $detalle[] = [
                'docfuncionario' => $fila->documento,
                'nomfuncionario' => $fila->nombre,
                'cod_funcionario' => $fila->contrato,
                'valorretencion' => $valor,
                'tipopago' => $tipo,
                'dependiente' => $deducciones->dependientes ? 'S' : 'N',
                'procedimiento' => $fila->opciones->procedimiento,
                'vivienda' => $deducciones->vivienda,
                'medicina' => $deducciones->medicina,
                'valor_calculado' => $fila->calculada,
                'base' => $fila->base,
                'pasos' => json_encode($fila->pasos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ];
        }

        return $detalle;
    }

    /** @param  list<array<string, mixed>>  $detalle */
    private function insertar(int $id, array $detalle, string $fecha, object $preliquidacion, string $tipoRetencion): void
    {
        $comunes = [
            'cc' => $id, 'fecha' => $fecha, 'mes' => $preliquidacion->mes, 'vigencia' => $preliquidacion->vigencia, 'tiporetencion' => $tipoRetencion,
            'salbasico' => 0, 'estadopago' => 'N', 'estado' => 'S', 'id_nom' => 0,
        ];
        $this->db->table(self::DETALLE)->insert(array_map(static fn (array $fila): array => $fila + $comunes, $detalle));
    }

    /**
     * @param  array<string, mixed>  $fila  de `hum_retencionesfun`; las guardadas antes no tienen el cálculo
     * @return list<string>
     */
    private function linea(array $fila): array
    {
        $calculada = $fila['valor_calculado'] ?? null;

        return [
            (string) $fila['docfuncionario'], (string) $fila['nomfuncionario'], (string) ($fila['procedimiento'] ?? ''),
            $fila['dependiente'] === 'S' ? 'Sí' : 'No', AuditDetail::amount((float) $fila['vivienda']), AuditDetail::amount((float) $fila['medicina']),
            $calculada === null ? '' : AuditDetail::amount((float) $calculada), AuditDetail::amount((float) $fila['valorretencion']), (string) $fila['tipopago'],
        ];
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
