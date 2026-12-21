<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Throwable;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;

/**
 * Finaliza el presupuesto inicial de una vigencia amarrándolo al acto
 * administrativo que lo liquida, o quita el finalizado (ver
 * docs/es/presupuesto/liquidacion-presupuesto-inicial.md).
 *
 * Finalizar exige:
 * - una vigencia sin bloquear y sin finalizar;
 * - todas las bases de la red leídas, algo capturado, los ingresos iguales a
 *   los gastos y cada fuente cuadrada (ResumenPresupuestoInicialQuery);
 * - un acto de presupuesto inicial (`ccpetacuerdos.tipo` I) activo, de la
 *   vigencia o de la anterior, cuyo valor inicial sea el total del
 *   presupuesto.
 * Pone el acto en estado F (Finalizado) y escribe la fila de
 * `ccpet_presupuesto_inicial_cierre` en cada base de la red, para que sus
 * capturas tampoco guarden. Quitar el finalizado pide un motivo, vuelve el
 * acto a S y borra las filas. Las dos cosas quedan en la auditoría.
 */
final readonly class CierrePresupuestoInicialRecorder
{
    public const int LARGO_MINIMO_MOTIVO = 10;

    public const int LARGO_MAXIMO_MOTIVO = 300;

    /**
     * @param  list<SeccionRed>  $secciones  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $secciones)
    {
    }

    /**
     * @throws InvalidCapturaInicial
     */
    public function finalizar(string $vigencia, int $actoId, AuditContext $auditoria, string $funcion): void
    {
        $cierre = new CierrePresupuestoInicial($this->propia);
        if (! $cierre->hayTabla()) {
            throw new InvalidCapturaInicial('Falta la tabla '.CierrePresupuestoInicial::TABLA.': ejecute las migraciones de la base.');
        }
        $otras = $this->otrasBases();

        $this->propia->transaction(function () use ($vigencia, $actoId, $auditoria, $funcion, $cierre, $otras): void {
            if (! $this->propia->table('admbloqueoanio')->where('anio', $vigencia)->where('bloqueado', 'N')->exists()) {
                throw new InvalidCapturaInicial("La vigencia {$vigencia} está cerrada.");
            }
            if ($cierre->de($vigencia) !== null) {
                throw new InvalidCapturaInicial("El presupuesto inicial de {$vigencia} ya está finalizado.");
            }
            $acto = $this->propia->table('ccpetacuerdos')->where('id_acuerdo', $actoId)->lockForUpdate()->first();
            if ($acto === null) {
                throw new InvalidCapturaInicial('Seleccione el acto administrativo que liquida el presupuesto.', ['acto' => ['Seleccione el acto administrativo.']]);
            }
            $resumen = (new ResumenPresupuestoInicialQuery($this->propia, $this->secciones))->resumen($vigencia);
            self::exigirCuadre($vigencia, $resumen);
            self::exigirActo($vigencia, $acto, $resumen['ingresos']);

            $nombreActo = self::nombreActo($acto);
            $fila = [
                'vigencia' => $vigencia, 'id_acuerdo' => $actoId, 'acto' => $nombreActo, 'base' => $this->propia->getDatabaseName(),
                'ingresos' => $resumen['ingresos'], 'gastos' => $resumen['gastos'], 'usuario_id' => $auditoria->userId, 'fecha' => $auditoria->recordedAt,
            ];
            $this->propia->table('ccpetacuerdos')->where('id_acuerdo', $actoId)->update(['estado' => 'F']);
            $this->propia->table(CierrePresupuestoInicial::TABLA)->insert($fila);
            $escritas = [];
            try {
                foreach ($otras as $nombre => $base) {
                    $base->table(CierrePresupuestoInicial::TABLA)->where('vigencia', $vigencia)->delete();
                    $base->table(CierrePresupuestoInicial::TABLA)->insert($fila);
                    $escritas[$nombre] = $base;
                }
            } catch (Throwable $error) {
                foreach ($escritas as $base) {
                    $base->table(CierrePresupuestoInicial::TABLA)->where('vigencia', $vigencia)->delete();
                }

                throw new InvalidCapturaInicial('No se pudo finalizar en todas las bases de la red ('.$error->getMessage().'); no se finalizó.');
            }

            $this->auditar($auditoria, AuditAction::Close, $funcion, $vigencia, AuditDetail::changes(
                ['Vigencia' => $vigencia, 'Acto administrativo' => $nombreActo, 'Ingresos' => AuditDetail::amount($resumen['ingresos']), 'Gastos' => AuditDetail::amount($resumen['gastos'])],
                ['Presupuesto inicial' => 'Sin finalizar', 'Estado del acto' => 'Activo'],
                ['Presupuesto inicial' => 'Finalizado', 'Estado del acto' => 'Finalizado'],
            ));
        });
    }

    /**
     * @throws InvalidCapturaInicial
     */
    public function reabrir(string $vigencia, string $motivo, AuditContext $auditoria, string $funcion): void
    {
        $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? '');
        $largo = mb_strlen($motivo);
        if ($largo < self::LARGO_MINIMO_MOTIVO || $largo > self::LARGO_MAXIMO_MOTIVO) {
            $mensaje = 'El motivo debe tener de '.self::LARGO_MINIMO_MOTIVO.' a '.self::LARGO_MAXIMO_MOTIVO.' caracteres.';

            throw new InvalidCapturaInicial('Escriba el motivo para quitar el finalizado ('.self::LARGO_MINIMO_MOTIVO.' a '.self::LARGO_MAXIMO_MOTIVO.' caracteres).', ['motivo' => [$mensaje]]);
        }
        $cierre = new CierrePresupuestoInicial($this->propia);
        $otras = $this->otrasBases();

        $this->propia->transaction(function () use ($vigencia, $motivo, $auditoria, $funcion, $cierre, $otras): void {
            $fila = $cierre->de($vigencia);
            if ($fila === null) {
                throw new InvalidCapturaInicial("El presupuesto inicial de {$vigencia} no está finalizado.");
            }
            $estado = $this->propia->table('ccpetacuerdos')->where('id_acuerdo', $fila['id_acuerdo'])->lockForUpdate()->value('estado');
            if ($estado === 'F') {
                $this->propia->table('ccpetacuerdos')->where('id_acuerdo', $fila['id_acuerdo'])->update(['estado' => 'S']);
            }
            $this->propia->table(CierrePresupuestoInicial::TABLA)->where('vigencia', $vigencia)->delete();
            foreach ($otras as $base) {
                if ((new CierrePresupuestoInicial($base))->hayTabla()) {
                    $base->table(CierrePresupuestoInicial::TABLA)->where('vigencia', $vigencia)->delete();
                }
            }

            $this->auditar($auditoria, AuditAction::Reopen, $funcion, $vigencia, AuditDetail::changes(
                ['Vigencia' => $vigencia, 'Acto administrativo' => $fila['acto'], 'Motivo para quitar el finalizado' => $motivo],
                ['Presupuesto inicial' => 'Finalizado', 'Estado del acto' => 'Finalizado'],
                ['Presupuesto inicial' => 'Sin finalizar', 'Estado del acto' => $estado === 'F' ? 'Activo' : 'Finalizado'],
            ));
        });
    }

    /**
     * Lo que impide finalizar por el cuadre, o nada.
     *
     * @param  array{ingresos: float, gastos: float, diferencia: float, fuentes_descuadradas: int, sin_leer: list<string>}  $resumen
     *
     * @throws InvalidCapturaInicial
     */
    public static function exigirCuadre(string $vigencia, array $resumen): void
    {
        if ($resumen['sin_leer'] !== []) {
            throw new InvalidCapturaInicial('No se pudo leer la base de '.implode(', ', $resumen['sin_leer']).': intente de nuevo para revisar sus gastos.');
        }
        if ($resumen['ingresos'] <= 0.0) {
            throw new InvalidCapturaInicial("No hay presupuesto inicial de ingresos capturado en {$vigencia}.");
        }
        if (abs($resumen['diferencia']) >= 0.005) {
            throw new InvalidCapturaInicial('Los ingresos ($'.number_format($resumen['ingresos'], 2).') y los gastos ($'.number_format($resumen['gastos'], 2).') no son iguales: la diferencia es $'.number_format($resumen['diferencia'], 2).'.');
        }
        if ($resumen['fuentes_descuadradas'] > 0) {
            $fuentes = $resumen['fuentes_descuadradas'];

            throw new InvalidCapturaInicial($fuentes.' fuente'.($fuentes === 1 ? ' no cuadra' : 's no cuadran').': revíselas en Diferencia entre fuentes de financiamiento.');
        }
    }

    /**
     * @throws InvalidCapturaInicial
     */
    private static function exigirActo(string $vigencia, object $acto, float $total): void
    {
        $error = static fn (string $mensaje): InvalidCapturaInicial => new InvalidCapturaInicial($mensaje, ['acto' => [$mensaje]]);
        if ((string) $acto->tipo !== 'I') {
            throw $error('El acto administrativo no es de presupuesto inicial.');
        }
        if ((string) $acto->estado !== 'S') {
            throw $error('El acto administrativo no está activo (está '.((string) $acto->estado === 'F' ? 'finalizado' : 'anulado').').');
        }
        if (! in_array((string) $acto->vigencia, [(string) ((int) $vigencia - 1), $vigencia], true)) {
            throw $error('El acto administrativo es de '.$acto->vigencia.': debe ser de '.((int) $vigencia - 1).' o '.$vigencia.'.');
        }
        if (abs(round((float) $acto->valorinicial, 2) - round($total, 2)) >= 0.005) {
            throw $error('El valor inicial del acto ($'.number_format((float) $acto->valorinicial, 2).') no es el total del presupuesto ($'.number_format($total, 2).'): corrija el acto o el presupuesto.');
        }
    }

    private static function nombreActo(object $acto): string
    {
        $fecha = preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $acto->fecha, $partes) === 1 ? "{$partes[3]}/{$partes[2]}/{$partes[1]}" : (string) $acto->fecha;

        return mb_substr('N° '.$acto->consecutivo.' del '.$fecha, 0, 300);
    }

    /**
     * Las bases de la red distintas de la propia, abiertas antes de escribir.
     *
     * @return array<string, Connection>
     *
     * @throws InvalidCapturaInicial si alguna no se puede abrir
     */
    private function otrasBases(): array
    {
        $bases = [];
        foreach ($this->secciones as $seccion) {
            try {
                $base = $seccion->conexion();
            } catch (InvalidModificacion) {
                throw new InvalidCapturaInicial('No se pudo abrir la base de '.$seccion->codigo.' - '.$seccion->nombre.': intente de nuevo.');
            }
            if ($base !== $this->propia && $base->getDatabaseName() !== $this->propia->getDatabaseName()) {
                $bases[$seccion->codigo.' - '.$seccion->nombre] = $base;
            }
        }

        return $bases;
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $funcion, string $vigencia, AuditDetail $detalle): void
    {
        $this->propia->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $vigencia, 'detalle' => $detalle->toJson(),
        ]);
    }
}
