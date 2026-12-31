<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Novedad\NovedadNomina;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/**
 * Crea, edita, anula, activa y elimina una preliquidación: la cabecera, los renglones y la
 * auditoría se guardan juntos o no se guarda nada. Los valores los pone CalculoPreliquidacion.
 */
final readonly class PreliquidacionRecorder
{
    private const string FUNCION = 'Preliquidaciones de nomina';

    private const string CABECERA = 'hum_novedadespagos_cab';

    private const string DETALLE = 'hum_novedadespagos';

    private const string EXTRAS = 'hum_novedadextras';

    /** Lo que se compara para saber si un renglón cambió. */
    private const array COMPARADAS = ['tipo', 'descripcion', 'idfun', 'cargo_id', 'valorb', 'dias', 'valord', 'dias_vacaciones', 'dias_incapacidad', 'dias_laborados', 'valor_calculado', 'calculo', 'motivo', 'pse', 'psr', 'ppe', 'ppr', 'parl', 'pccf', 'picbf', 'psena', 'pitec', 'pesap'];

    /** Lo que cabe en la columna. */
    private const int MAX_NOMBRE = 100;

    private PreliquidacionReader $preliquidaciones;

    public function __construct(private Connection $db)
    {
        $this->preliquidaciones = new PreliquidacionReader($db);
    }

    /**
     * @return int su número
     *
     * @throws InvalidPreliquidacion
     * @throws SinVariablesGenerales
     */
    public function crear(PreliquidacionForm $form, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($form, $auditoria): int {
            $resultado = (new CalculoPreliquidacion($this->db))->de($form, guardar: true);
            $id = (int) $this->db->table(self::CABECERA)->insertGetId(['fecha' => $form->fecha, 'estado' => 'S', 'prenomina' => 0, ...$this->cabecera($form, 0)]);
            $this->insertar($id, $form, $resultado, []);
            $this->auditar($auditoria, AuditAction::Create, $id);

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidPreliquidacion
     * @throws SinVariablesGenerales
     */
    public function editar(int $id, PreliquidacionForm $form, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $form, $auditoria): bool {
            $guardada = $this->bloquear($id);
            if ($guardada->estado !== 'S') {
                throw new InvalidPreliquidacion("La preliquidación $id está anulada. Actívela para cambiarla.");
            }
            $this->exigirSinPago($id, $guardada, 'cambiar');
            $antes = NovedadNomina::Preliquidacion->foto($this->db, $id);
            $resultado = (new CalculoPreliquidacion($this->db))->de($form, $id, true);
            $cabecera = $this->cabecera($form, $id);
            $aportes = $this->preliquidaciones->renglones($id)->whereIn('tipo', [VariablesPreliquidacion::ALIMENTACION, VariablesPreliquidacion::TRANSPORTE])
                ->keyBy(static fn (object $fila): string => $fila->tipo.'|'.(int) $fila->idfun)->map(static fn (object $fila): Aportes => Aportes::fromRow($fila))->all();
            $filas = $this->renglones($id, $form, $resultado, $aportes);
            $iguales = array_all($cabecera, static fn (mixed $valor, string $columna): bool => (string) $guardada->{$columna} === (string) $valor)
                && self::comparables($filas) === self::comparables($this->preliquidaciones->renglones($id)->map(static fn (object $fila): array => (array) $fila)->all())
                && array_column($resultado->horas, 'horas') === array_column($this->preliquidaciones->guardada($id)->horas, 'horas');
            if ($iguales) {
                return false;
            }
            $this->db->table(self::CABECERA)->where('id', $id)->update($cabecera);
            $this->borrarRenglones($id);
            $this->insertar($id, $form, $resultado, $aportes);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);

            return true;
        });
    }

    /**
     * Una anulada no se paga ni se cuenta en las prestaciones.
     *
     * @throws InvalidPreliquidacion
     */
    public function cambiarEstado(int $id, bool $activar, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activar, $auditoria): void {
            $guardada = $this->bloquear($id);
            if (($guardada->estado === 'S') === $activar) {
                throw new InvalidPreliquidacion("La preliquidación $id ya estaba ".($activar ? 'activa.' : 'anulada.'));
            }
            if (! $activar) {
                $this->exigirSinPago($id, $guardada, 'anular');
                $this->exigirSinRetencion($id);
            }
            $antes = NovedadNomina::Preliquidacion->foto($this->db, $id);
            $this->db->table(self::CABECERA)->where('id', $id)->update(['estado' => $activar ? 'S' : 'N']);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);
        });
    }

    /**
     * Las demás conservan su número: los pagos y las retenciones las buscan por él.
     *
     * @throws InvalidPreliquidacion
     */
    public function eliminar(int $id, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $auditoria): void {
            $this->exigirSinPago($id, $this->bloquear($id), 'eliminar');
            // Una retención inactiva también la señala.
            if ($this->db->table('hum_retencionesfun_cab')->where('novedad_id', $id)->exists()) {
                throw new InvalidPreliquidacion("La preliquidación $id tiene una retención. Puede anularla, pero no eliminarla.");
            }
            $this->auditar($auditoria, AuditAction::Delete, $id);
            $this->borrarRenglones($id);
            $this->db->table(self::CABECERA)->where('id', $id)->delete();
        });
    }

    /** @throws InvalidPreliquidacion */
    private function bloquear(int $id): object
    {
        return $this->db->table(self::CABECERA)->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidPreliquidacion("La preliquidación $id no existe.");
    }

    private function exigirSinPago(int $id, object $guardada, string $accion): void
    {
        if ((int) $guardada->prenomina > 0) {
            throw new InvalidPreliquidacion("La preliquidación $id ya está en la liquidación ".(int) $guardada->prenomina.". No se puede $accion.");
        }
    }

    private function exigirSinRetencion(int $id): void
    {
        $retencion = $this->preliquidaciones->retencion($id);
        if ($retencion !== null) {
            throw new InvalidPreliquidacion("La preliquidación $id tiene la retención $retencion. Anule primero la retención.");
        }
    }

    /** @return array<string, mixed> */
    private function cabecera(PreliquidacionForm $form, int $id): array
    {
        return ['fecha_nueva' => $form->fecha, 'mes' => (string) $form->mes->mes, 'vigencia' => (string) $form->mes->anio, 'descripcion' => $form->descripcion, 'horas_mensuales' => (new HorasPreliquidacion($this->db))->de($form->mes->anio, $id)];
    }

    private function borrarRenglones(int $id): void
    {
        $this->db->table(self::DETALLE)->where('codigo', $id)->delete();
        $this->db->table(self::EXTRAS)->where('cab_id', $id)->delete();
    }

    /** @param  array<string, Aportes>  $aportes */
    private function insertar(int $id, PreliquidacionForm $form, ResultadoPreliquidacion $resultado, array $aportes): void
    {
        foreach (array_chunk($this->renglones($id, $form, $resultado, $aportes), 200) as $filas) {
            $this->db->table(self::DETALLE)->insert($filas);
        }
        foreach ($resultado->horas as $fila) {
            $horas = [];
            foreach (TipoHora::cases() as $tipo) {
                $horas[$tipo->columna()] = $fila->horas[$tipo->value];
            }
            $this->db->table(self::EXTRAS)->insert(['cab_id' => $id, 'contrato_id' => $fila->contrato, ...$horas, 'salario' => $fila->salario, 'total_extra' => $fila->extras, 'total_recargo' => $fila->recargos, 'total' => $fila->total, ...$fila->aportes->columnas()]);
        }
    }

    /**
     * Las filas de hum_novedadespagos. Un auxilio en cero no se guarda: Pago empleados no lo lee.
     *
     * @param  array<string, Aportes>  $aportes  los que ya tenían los auxilios, por "variable|contrato"; los demás, los de Parametrización
     * @return list<array<string, mixed>>
     */
    private function renglones(int $id, PreliquidacionForm $form, ResultadoPreliquidacion $resultado, array $aportes): array
    {
        $variables = VariablesPreliquidacion::leer($this->db);
        $fila = static fn (string $tipo, RenglonSueldo|RenglonHoras|RenglonPago $renglon, int $dias, float $valor, Aportes $aportes, array $mas = []): array => [
            'codigo' => $id, 'fecha' => $form->fecha, 'mes' => (string) $form->mes->mes, 'vigencia' => (string) $form->mes->anio, 'tipo' => $tipo, 'descripcion' => $form->descripcion,
            'idfun' => $renglon->contrato, 'documento' => $renglon->documento, 'nombrefun' => mb_substr($renglon->nombre, 0, self::MAX_NOMBRE), 'valorb' => $renglon->salario, 'dias' => $dias, 'valord' => $valor,
            ...$aportes->columnas(),
            // Nadie las lee: la preliquidación ya no escoge el presupuesto.
            'codpre' => 0, 'secpresu' => '', 'tippresu1' => '', 'tippresu2' => '', 'tippresu3' => '',
            'estado' => 'S', 'cargo_id' => null, 'dias_vacaciones' => 0, 'dias_incapacidad' => 0, 'dias_laborados' => 0, 'valor_calculado' => null, 'calculo' => '', 'motivo' => '',
            ...$mas,
        ];
        $filas = [];
        foreach ($resultado->sueldos as $sueldo) {
            $dias = ['cargo_id' => $sueldo->cargo, 'dias_vacaciones' => $sueldo->vacaciones, 'dias_incapacidad' => $sueldo->incapacidad, 'dias_laborados' => $sueldo->laborados];
            $filas[] = $fila(VariablesPreliquidacion::SUELDO, $sueldo, $sueldo->dias, $sueldo->sueldo, $sueldo->aportes, $dias);
            foreach ([VariablesPreliquidacion::ALIMENTACION => $sueldo->alimentacion, VariablesPreliquidacion::TRANSPORTE => $sueldo->transporte] as $tipo => $valor) {
                if ($valor > 0) {
                    $filas[] = $fila((string) $tipo, $sueldo, $sueldo->dias, $valor, $aportes["$tipo|{$sueldo->contrato}"] ?? $variables->aportes((string) $tipo), $dias);
                }
            }
        }
        foreach ($resultado->horas as $horas) {
            $filas[] = $fila(VariablesPreliquidacion::HORAS, $horas, 30, $horas->total, $horas->aportes, ['cargo_id' => $horas->cargo]);
        }
        foreach ($resultado->pagos as $pago) {
            $filas[] = $fila($pago->variable, $pago, $pago->dias, $pago->valor, $pago->aportes, ['valor_calculado' => $pago->calculado, 'calculo' => $pago->cuenta, 'motivo' => $pago->motivo]);
        }

        return $filas;
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<string>  en orden, para comparar
     */
    private static function comparables(array $filas): array
    {
        $textos = array_map(static fn (array $fila): string => implode('|', array_map(static fn (string $columna): string => is_numeric($fila[$columna]) ? (string) (float) $fila[$columna] : (string) $fila[$columna], self::COMPARADAS)), $filas);
        sort($textos);

        return $textos;
    }

    /** @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes */
    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, ?array $antes = null): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, NovedadNomina::Preliquidacion->auditar($this->db, $id, $antes)));
    }
}
