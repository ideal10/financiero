<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;

/**
 * Guarda el valor inicial de una cuenta y una fuente (y, en ingresos, sus
 * atributos CUIPO) en una transacción con su auditoría.
 *
 * Se conserva de IngresosInicialModel y GastosInicialModel, cada cosa con su
 * prueba:
 * - el valor reemplaza la fila de la tabla del inicial (`ccpetinicialing` /
 *   `ccpetinicialgastosfun`) de la cuenta, la
 *   fuente, la dependencia, la vigencia del gasto, la situación de fondos,
 *   la vigencia y el producto o servicio (ver CapturaInicialQuery::rubro());
 *   un valor cero también se guarda;
 * - en ingresos, los atributos reemplazan la fila de `ccpet_destinoespecifico` de la
 *   cuenta (con su auxiliar), la fuente y la dependencia; sin fecha de norma
 *   se guarda 0000-00-00.
 *
 * Diferencias deliberadas (en docs/es/presupuesto/presupuesto-inicial-captura.md):
 * - solo se guarda en una vigencia abierta, una dependencia activa, una
 *   cuenta de captura seleccionada por la dependencia y una fuente, vigencia
 *   del gasto, detalle sectorial, tipo de norma, política pública (o la 1
 *   de la legacy, "sin definir") y tercero que existen;
 * - sin destinación específica la norma queda vacía, y con ella el tipo,
 *   el número y la fecha son obligatorios;
 * - la auditoría guarda lo que cambió (la legacy guardaba una cabecera sin
 *   el valor).
 * - no guarda en una vigencia cuyo presupuesto inicial está finalizado
 *   (CierrePresupuestoInicial).
 */
final readonly class CapturaInicialRecorder
{
    public function __construct(private Connection $db, private CapturaInicialQuery $query)
    {
    }

    /**
     * @throws InvalidCapturaInicial
     */
    public function guardar(ValorInicial $nuevo, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($nuevo, $auditoria, $funcion): void {
            $filtro = $nuevo->filtro;
            $atributos = $nuevo->atributos;
            if (! $this->db->table('admbloqueoanio')->where('anio', $filtro->vigencia)->where('bloqueado', 'N')->exists()) {
                throw new InvalidCapturaInicial("La vigencia {$filtro->vigencia} está cerrada.", ['vigencia' => ['La vigencia está cerrada.']]);
            }
            (new CierrePresupuestoInicial($this->db))->exigirAbierto($filtro->vigencia);
            if (! $this->db->table('pptoseccion_presupuestal')->where('id_seccion_presupuestal', $filtro->dependencia)->where('estado', 'S')->exists()) {
                throw new InvalidCapturaInicial('La dependencia no está activa.', ['dependencia' => ['La dependencia no está activa.']]);
            }
            $nombreVigenciaGasto = $this->query->nombreVigenciaGasto($filtro->vigenciaGasto);
            if ($nombreVigenciaGasto === null) {
                throw new InvalidCapturaInicial('La vigencia del gasto no existe.', ['vigencia_gasto' => ['La vigencia del gasto no existe.']]);
            }
            $cuenta = $this->query->cuentaCaptura($filtro->dependencia, $nuevo->cuenta);
            if ($cuenta === null) {
                throw new InvalidCapturaInicial('La cuenta no es de captura o la dependencia no la tiene seleccionada.', ['cuenta' => ['La cuenta no está seleccionada por la dependencia.']]);
            }
            $nombreFuente = $this->query->nombreFuente($nuevo->fuente);
            if ($nombreFuente === null) {
                throw new InvalidCapturaInicial('La fuente no existe.', ['fuente' => ['La fuente no existe.']]);
            }
            if ($atributos !== null) {
                $this->validarAtributos($atributos);
            }

            [$cuentaGuardada, $producto] = $this->query->rubro($nuevo->cuenta);
            $llave = [
                'cuenta' => $cuentaGuardada, 'fuente' => $nuevo->fuente, 'seccion_presupuestal' => $filtro->dependencia,
                'vigencia_gasto' => $filtro->vigenciaGasto, 'medio_pago' => $filtro->medioPago, 'vigencia' => $filtro->vigencia,
                'producto_servicio' => $producto,
            ];
            $tabla = $this->query->catalogo->tablaInicial();
            $valorAntes = $this->db->table($tabla)->where($llave)->orderBy('id')->value('valor');
            $antes = $atributos === null ? null : $this->query->atributos($filtro->dependencia, $nuevo->cuenta, $nuevo->fuente);

            $this->db->table($tabla)->where($llave)->delete();
            $this->db->table($tabla)->insert([...$llave, 'valor' => $nuevo->valor]);

            if ($atributos !== null) {
                $llaveAtributos = ['cuenta' => $nuevo->cuenta, 'fuente' => $nuevo->fuente, 'seccion' => $filtro->dependencia];
                $this->db->table('ccpet_destinoespecifico')->where($llaveAtributos)->delete();
                $this->db->table('ccpet_destinoespecifico')->insert([...$llaveAtributos, ...$atributos->toRow()]);
            }

            $contexto = [
                'Vigencia' => $filtro->vigencia,
                'Dependencia' => $filtro->dependencia,
                'Vigencia del gasto' => $filtro->vigenciaGasto.' - '.$nombreVigenciaGasto,
                'Situación de fondos' => FiltroCapturaInicial::MEDIOS_PAGO[$filtro->medioPago],
                'Cuenta' => $cuenta['codigo'].' '.$cuenta['nombre'],
                'Fuente' => $nuevo->fuente.' '.$nombreFuente,
            ];
            $despues = $this->campos($nuevo->valor, $atributos);
            $detalle = $valorAntes === null && ! ($antes['guardados'] ?? false)
                ? new AuditDetail([...$contexto, ...$despues])
                : AuditDetail::changes($contexto, $this->campos($valorAntes === null ? null : (float) $valorAntes, $antes['atributos'] ?? null), $despues);
            $this->auditar(
                $auditoria,
                $funcion,
                $valorAntes === null ? AuditAction::Create : AuditAction::Edit,
                implode('-', [$nuevo->cuenta, $nuevo->fuente, $filtro->dependencia, $filtro->medioPago, $filtro->vigenciaGasto]),
                $detalle,
            );
        });
    }

    /**
     * @throws InvalidCapturaInicial
     */
    private function validarAtributos(AtributosIngreso $atributos): void
    {
        $parametro = fn (int $tipo, string $codigo): bool => $this->db->table('ccpparametroscuipo')
            ->where('tipo', $tipo)->where('codigo', $codigo)->where('estado', 'S')->exists();
        $errores = [];
        if (! $parametro(1, $atributos->detalleSectorial)) {
            $errores['detalle_sectorial'] = ['El detalle sectorial no existe.'];
        }
        if ($atributos->destinacionEspecifica && ! $parametro(2, $atributos->tipoNorma)) {
            $errores['tipo_norma'] = ['El tipo de norma no existe.'];
        }
        if ($atributos->politicaPublica !== AtributosIngreso::SIN_POLITICA && ! $this->db->table('ccpet_politicapublica')->where('codigo', $atributos->politicaPublica)->exists()) {
            $errores['politica_publica'] = ['La política pública no existe.'];
        }
        if ($atributos->idEntidad !== 0 && $this->query->tercero($atributos->idEntidad) === null) {
            $errores['id_entidad'] = ['El tercero oficial no existe.'];
        }
        if ($errores !== []) {
            throw new InvalidCapturaInicial('Revise los campos marcados.', $errores);
        }
    }

    /**
     * Lo que se audita de un valor y sus atributos.
     *
     * @return array<string, string>
     */
    private function campos(?float $valor, ?AtributosIngreso $atributos): array
    {
        if ($atributos === null) {
            return array_filter(['Valor' => $valor === null ? '' : number_format($valor, 2)], fn (string $valor): bool => $valor !== '');
        }
        $tercero = $this->query->tercero($atributos->idEntidad);

        return array_filter([
            'Valor' => $valor === null ? '' : number_format($valor, 2),
            'Destinación específica' => $atributos->destinacionEspecifica ? 'Sí' : 'No',
            'Tipo de norma' => $atributos->tipoNorma,
            'Número de norma' => $atributos->numeroNorma,
            'Fecha de norma' => $atributos->fechaNorma,
            'Detalle sectorial' => $atributos->detalleSectorial,
            'Política pública' => $atributos->politicaPublica,
            'Tercero oficial' => $tercero === null ? '' : $tercero['nit'].' '.$tercero['nombre'],
        ], fn (string $valor): bool => $valor !== '');
    }

    private function auditar(AuditContext $auditoria, string $funcion, AuditAction $accion, string $consecutivo, AuditDetail $detalle): void
    {
        if ($auditoria->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $consecutivo, 'detalle' => $detalle->toJson(),
        ]);
    }
}
