<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Los cambios de Herramientas > Catálogo de cuentas para uso de la entidad:
 * marcar o desmarcar una cuenta para la dependencia y reemplazar los
 * auxiliares de una cuenta, cada uno en una transacción con su auditoría.
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - marcar guarda la cuenta (con el auxiliar) en las seleccionadas de la
 *   dependencia con su nombre, tipo C, nivel y el usuario; desmarcar la
 *   borra;
 * - guardar auxiliares borra los de la cuenta y la dependencia (de todas las
 *   versiones) y crea los enviados en la última versión, con los datos de la
 *   cuenta (nombre, padre, nivel, tipo, municipio, departamento) y
 *   `utilizadas = 'S'`;
 * - si son por CPC se marca en todas las filas de la cuenta de la última
 *   versión, también los auxiliares de otras dependencias.
 *
 * Diferencias deliberadas (en docs/es/presupuesto/seleccion-cuentas.md):
 * - no se quita un auxiliar que ya tiene presupuesto en la dependencia
 *   (inicial, adiciones, reducciones o traslados): la legacy lo borraba;
 * - marcar dos veces no duplica la fila, y solo se marcan cuentas de
 *   captura que la dependencia ve;
 * - cada cambio deja auditoría (la legacy no auditaba).
 */
final readonly class SeleccionCuentasRecorder
{
    private const array COLUMNAS = ['Código', 'Nombre'];

    public function __construct(private Connection $db, private CatalogoCuentasQuery $query)
    {
    }

    /**
     * @throws InvalidSeleccionCuentas
     */
    public function marcar(CatalogoPresupuestal $catalogo, string $dependencia, string $rubro, bool $seleccionar, string $usuario, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($catalogo, $dependencia, $rubro, $seleccionar, $usuario, $auditoria, $funcion): void {
            $cuenta = $this->query->cuentaCaptura($catalogo, $dependencia, $rubro);
            if ($cuenta === null) {
                throw new InvalidSeleccionCuentas('La cuenta no es de captura o no está en el catálogo de la dependencia.');
            }
            $tabla = $this->db->table($catalogo->tablaSeleccionadas());
            if ($seleccionar === $cuenta->seleccionada) {
                return;
            }
            if ($seleccionar) {
                $tabla->insert(['codigo' => $rubro, 'nombre' => $cuenta->nombreCompleto(), 'tipo' => 'C', 'nivel' => $cuenta->nivel, 'user' => $usuario, 'dependencia' => $dependencia]);
            } else {
                $tabla->where('codigo', $rubro)->where('dependencia', $dependencia)->delete();
            }
            $this->auditar($auditoria, $funcion, AuditAction::Edit, $rubro, AuditDetail::changes(
                $this->contexto($catalogo, $dependencia, $rubro.' '.$cuenta->nombreCompleto()),
                ['Para uso de la entidad' => $seleccionar ? 'No' : 'Sí'],
                ['Para uso de la entidad' => $seleccionar ? 'Sí' : 'No'],
            ));
        });
    }

    /**
     * @throws InvalidSeleccionCuentas
     */
    public function guardarAuxiliares(CatalogoPresupuestal $catalogo, AuxiliaresCuenta $nuevos, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($catalogo, $nuevos, $auditoria, $funcion): void {
            $base = $this->query->cuentaBase($catalogo, $nuevos->codigo);
            if ($base === null) {
                throw new InvalidSeleccionCuentas('Solo las cuentas de captura del CCPET llevan auxiliares.');
            }
            if (! $this->db->table('pptoseccion_presupuestal')->where('id_seccion_presupuestal', $nuevos->dependencia)->where('estado', 'S')->exists()) {
                throw new InvalidSeleccionCuentas('La dependencia no está activa.');
            }
            $antes = $this->query->auxiliares($catalogo, $nuevos->codigo, $nuevos->dependencia);
            $quitados = array_values(array_diff(array_column($antes['auxiliares'], 'codigo_auxiliar'), array_column($nuevos->auxiliares, 'codigo_auxiliar')));
            $enUso = $this->query->auxiliaresEnUso($catalogo, $nuevos->codigo, $nuevos->dependencia, $quitados);
            if ($enUso !== []) {
                $codigos = implode(', ', array_map(fn (string $a): string => $nuevos->codigo.'-'.$a, $enUso));
                throw new InvalidSeleccionCuentas("No se puede quitar {$codigos}: ya tiene presupuesto en la dependencia.", ['auxiliares' => ["No se puede quitar {$codigos}: ya tiene presupuesto en la dependencia."]]);
            }

            $tabla = $catalogo->tablaCuentas();
            $this->db->table($tabla)->where('codigo', $nuevos->codigo)->whereRaw("version = (SELECT MAX(version) FROM (SELECT version FROM {$tabla}) v)")
                ->update(['cpc' => $nuevos->conCpc ? 1 : 0]);
            $this->db->table($tabla)->where('codigo', $nuevos->codigo)->where('codigo_auxiliar', '<>', '')->where('dependencia', $nuevos->dependencia)->delete();
            foreach ($nuevos->auxiliares as $auxiliar) {
                $this->db->table($tabla)->insert([
                    'codigo' => $nuevos->codigo, 'nombre' => $base->nombre, 'padre' => $base->padre, 'nivel' => $base->nivel, 'version' => $base->version,
                    'tipo' => $base->tipo, 'municipio' => $base->municipio, 'departamento' => $base->departamento,
                    'codigo_auxiliar' => $auxiliar['codigo_auxiliar'], 'nombre_auxiliar' => $auxiliar['nombre'], 'dependencia' => $nuevos->dependencia,
                    'utilizadas' => 'S', 'cpc' => $nuevos->conCpc ? 1 : 0,
                ]);
            }

            $filas = fn (array $lista): array => array_map(fn (array $a): array => [$nuevos->codigo.'-'.$a['codigo_auxiliar'], $a['nombre']], $lista);
            $contexto = $this->contexto($catalogo, $nuevos->dependencia, $nuevos->codigo.' '.$base->nombre);
            $detalle = $antes['auxiliares'] === []
                ? new AuditDetail([...$contexto, 'Auxiliares por CPC' => $nuevos->conCpc ? 'Sí' : 'No'], self::COLUMNAS, $filas($nuevos->auxiliares))
                : AuditDetail::changes($contexto, ['Auxiliares por CPC' => $antes['cpc'] ? 'Sí' : 'No'], ['Auxiliares por CPC' => $nuevos->conCpc ? 'Sí' : 'No'], self::COLUMNAS, $filas($antes['auxiliares']), $filas($nuevos->auxiliares));
            $this->auditar($auditoria, $funcion, $antes['auxiliares'] === [] ? AuditAction::Create : AuditAction::Edit, $nuevos->codigo, $detalle);
        });
    }

    /**
     * @return array<string, string>
     */
    private function contexto(CatalogoPresupuestal $catalogo, string $dependencia, string $cuenta): array
    {
        return ['Catálogo' => ucfirst($catalogo->nombre()), 'Dependencia' => $dependencia, 'Cuenta' => $cuenta];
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
