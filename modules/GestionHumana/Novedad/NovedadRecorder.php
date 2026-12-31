<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea, edita, activa e inactiva las vacaciones y las incapacidades: la novedad, sus meses y la
 * auditoría se guardan juntos o no se guarda nada.
 *
 * El salario, la persona, los meses y los totales los pone el servidor; de la pantalla solo se
 * toman los días y el valor del día, que se pueden cambiar a mano.
 */
final readonly class NovedadRecorder
{
    private const int DIAS_MES = 30;

    private CalculoNovedad $calculo;

    private NovedadReader $novedades;

    public function __construct(private Connection $db, private ClaseNovedad $clase)
    {
        $this->calculo = new CalculoNovedad($db);
        $this->novedades = new NovedadReader($db, $clase);
    }

    /**
     * @return int su número
     *
     * @throws InvalidNovedad
     */
    public function crear(NovedadForm $form, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($form, $auditoria): int {
            $calculo = $this->calculo->de($form);
            $lineas = $this->escritas($calculo->lineas, $form->lineas);
            $fecha = substr($auditoria->recordedAt, 0, 10);
            $id = (int) $this->db->table($this->clase->tabla())->insertGetId([
                'fecha' => $fecha, 'vigencia' => substr($fecha, 0, 4), 'doc_funcionario' => $calculo->documento, 'cod_fun' => $form->contrato, 'estado' => 'S', 'nom_funcionario' => '',
                ...$this->cabecera($form, $calculo->salario, $lineas),
            ], $this->clase->llave());
            $this->guardarLineas($id, $form->contrato, $calculo->documento, $form->tipo, $lineas);
            $this->auditar($auditoria, AuditAction::Create, $id);

            return $id;
        });
    }

    /**
     * Cambia todo menos el contrato. Un mes que ya está en una nómina no se toca.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidNovedad
     */
    public function editar(int $id, NovedadForm $form, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $form, $auditoria): bool {
            $guardada = $this->guardada($id);
            $antes = $this->clase->auditoria()->foto($this->db, $id);
            $mismas = [$form->desde->format('Y-m-d'), $form->hasta->format('Y-m-d'), $form->tipo] === [$guardada->desde, $guardada->hasta, $guardada->tipo];
            // Sin otras fechas ni otro tipo no se vuelve a calcular: puede ser anterior a las reglas de hoy.
            $calculo = $mismas ? new ResultadoNovedad($guardada->documento, $guardada->salario, $guardada->lineas, []) : $this->calculo->de($form, $guardada);
            $lineas = $this->escritas($calculo->lineas, $form->lineas, $guardada->lineas);
            $this->exigirSinLiquidar($guardada, $form, $lineas);

            $cabecera = $this->cabecera($form, $calculo->salario, $lineas);
            $iguales = $mismas && $form->textos === $guardada->textos && [$form->salud, $form->riesgos, $form->parafiscales] === [$guardada->salud, $guardada->riesgos, $guardada->parafiscales] && self::iguales($lineas, $guardada->lineas);
            if ($iguales) {
                return false;
            }
            $this->db->table($this->clase->tabla())->where($this->clase->llave(), $id)->update($cabecera);
            if (! self::iguales($lineas, $guardada->lineas) || $form->tipo !== $guardada->tipo) {
                $this->db->table($this->clase->tablaDetalle())->where($this->clase->llave(), $id)->delete();
                $this->guardarLineas($id, $guardada->contrato, $guardada->documento, $form->tipo, $lineas);
            }
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);

            return true;
        });
    }

    /**
     * Inactiva no quita días de sueldo.
     *
     * @throws InvalidNovedad
     */
    public function cambiarEstado(int $id, bool $activar, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activar, $auditoria): void {
            $guardada = $this->guardada($id);
            if (($guardada->estado === 'S') === $activar) {
                throw new InvalidNovedad($this->clase->nombre($id).' ya '.($this->clase === ClaseNovedad::Vacacion ? 'estaban ' : 'estaba ').($activar ? 'activa' : 'inactiva').($this->clase === ClaseNovedad::Vacacion ? 's.' : '.'));
            }
            if ($activar) {
                $this->calculo->exigirLibres($this->clase, $guardada->tipo, $guardada->documento, $guardada->desde, $guardada->hasta, $id);
            }
            foreach ($this->tomados($guardada) as $periodo => $mes) {
                throw CalculoNovedad::liquidado($periodo, $mes);
            }
            $antes = $this->clase->auditoria()->foto($this->db, $id);
            $this->db->table($this->clase->tabla())->where($this->clase->llave(), $id)->update(['estado' => $activar ? 'S' : 'N']);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);
        });
    }

    /** @throws InvalidNovedad */
    private function guardada(int $id): NovedadGuardada
    {
        return $this->novedades->guardada($id, true) ?? throw new InvalidNovedad($this->clase->nombre($id).' no '.($this->clase === ClaseNovedad::Vacacion ? 'existen.' : 'existe.'));
    }

    /** @return array<string, MesDescontado> */
    private function tomados(NovedadGuardada $guardada): array
    {
        return $guardada->tomados((new NominasNovedad($this->db))->de($guardada));
    }

    /**
     * Lo que se escribió en cada mes calculado.
     *
     * @param  list<LineaNovedad>  $calculadas
     * @param  list<LineaNovedad>  $escritas
     * @param  list<LineaNovedad>  $guardadas
     * @return list<LineaNovedad>
     *
     * @throws InvalidNovedad si no son los mismos meses o alguno pasa de 30 días
     */
    private function escritas(array $calculadas, array $escritas, array $guardadas = []): array
    {
        if (count($calculadas) !== count($escritas) || ! array_all($calculadas, static fn (LineaNovedad $linea, int $indice): bool => $linea->esLaDe($escritas[$indice]))) {
            throw new InvalidNovedad('Los meses no son los de estas fechas. Recargue la página.', 'lineas');
        }
        $dias = [];
        foreach ($escritas as $linea) {
            $dias[$linea->periodo()] = ($dias[$linea->periodo()] ?? 0) + $linea->dias;
        }
        foreach ($dias as $periodo => $total) {
            $delMes = static fn (array $lineas): array => array_values(array_filter($lineas, static fn (LineaNovedad $linea): bool => $linea->periodo() === $periodo));
            // Las que se guardaron con 31 siguen así mientras no se cambien.
            if ($total > self::DIAS_MES && ! self::iguales($delMes($escritas), $delMes($guardadas))) {
                throw new InvalidNovedad(ucfirst(CalculoNovedad::mes($periodo))." tiene $total días. La nómina tiene meses de ".self::DIAS_MES.'.', 'lineas');
            }
        }

        return $escritas;
    }

    /** @param  list<LineaNovedad>  $lineas */
    private function exigirSinLiquidar(NovedadGuardada $guardada, NovedadForm $form, array $lineas): void
    {
        $aportes = [$form->salud, $form->riesgos, $form->parafiscales] === [$guardada->salud, $guardada->riesgos, $guardada->parafiscales];
        foreach ($this->tomados($guardada) as $periodo => $mes) {
            $delMes = static fn (array $todas): array => array_values(array_filter($todas, static fn (LineaNovedad $linea): bool => $linea->periodo() === $periodo));
            if (! $aportes || ! self::iguales($delMes($lineas), $delMes($guardada->lineas))) {
                throw CalculoNovedad::liquidado($periodo, $mes, $aportes ? 'lineas' : '');
            }
        }
    }

    /**
     * @param  list<LineaNovedad>  $unas
     * @param  list<LineaNovedad>  $otras
     */
    private static function iguales(array $unas, array $otras): bool
    {
        return count($unas) === count($otras) && array_all($unas, static fn (LineaNovedad $linea, int $indice): bool => $linea->esIgual($otras[$indice]));
    }

    /**
     * @param  list<LineaNovedad>  $lineas
     * @return array<string, mixed>
     */
    private function cabecera(NovedadForm $form, float $salario, array $lineas): array
    {
        return [
            'fecha_ini' => $form->desde->format('Y-m-d'), 'fecha_fin' => $form->hasta->format('Y-m-d'), $this->clase->columnaTipo() => $form->tipo, 'salario' => $salario,
            'paga_ibc' => $form->salud ? 'S' : 'N', 'paga_arl' => $form->riesgos ? 'S' : 'N', 'paga_para' => $form->parafiscales ? 'S' : 'N',
            'meses' => implode(' - ', array_unique(array_map(static fn (LineaNovedad $linea): string => ucfirst(explode(' ', CalculoNovedad::mes($linea->periodo()))[0]), $lineas))),
            // Las compensadas no tienen meses: sus días son los del calendario.
            'dias_total' => $lineas === [] ? $form->dias() : array_sum(array_column($lineas, 'dias')),
            'valor_total' => array_sum(array_map(static fn (LineaNovedad $linea): float => $linea->valor(), $lineas)),
            ...$form->textos,
        ];
    }

    /** @param  list<LineaNovedad>  $lineas */
    private function guardarLineas(int $id, int $contrato, string $documento, string $tipo, array $lineas): void
    {
        $this->db->table($this->clase->tablaDetalle())->insert(array_map(fn (LineaNovedad $linea): array => [
            $this->clase->llave() => $id, 'cod_fun' => $contrato, 'doc_funcionario' => $documento, 'vigencia' => (string) $linea->vigencia, 'mes' => (string) $linea->mes,
            $this->clase->columnaDias() => $linea->dias, 'valor_dia' => $linea->valorDia, 'valor_total' => $linea->valor(), 'estado' => 'S',
            ...($this->clase === ClaseNovedad::Incapacidad ? ['tipo_inca' => $tipo, 'porcentaje' => $linea->porcentaje] : []),
            // Nadie las lee: los aportes son los de la novedad.
            'pagar_ibc' => '', 'pagar_arl' => '', 'pagar_para' => '',
        ], $lineas));
    }

    /** @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes */
    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, ?array $antes = null): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, $this->clase->funcion(), (string) $id, $this->clase->auditoria()->auditar($this->db, $id, $antes)));
    }
}
