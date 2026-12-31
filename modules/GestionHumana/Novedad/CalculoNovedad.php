<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\GestionHumana\Contrato\ContratoNomina;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Incapacidad\CalculadoraIncapacidad;
use Modules\GestionHumana\Incapacidad\Licencia;
use Modules\GestionHumana\Incapacidad\ProrrogaRepository;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Cuántos días de sueldo quita cada mes de unas vacaciones o una incapacidad y cuánto valen,
 * con el salario del cargo que la persona tenía al empezar
 * (docs/es/gestion-humana/{vacaciones,incapacidades}.md).
 */
final readonly class CalculoNovedad
{
    private ContratoNomina $contratos;

    public function __construct(private Connection $db)
    {
        $this->contratos = new ContratoNomina($db);
    }

    /**
     * @param  NovedadGuardada|null  $guardada  la que se edita: conserva su salario y los meses ya liquidados
     *
     * @throws InvalidNovedad si con esos datos no se puede guardar
     */
    public function de(NovedadForm $form, ?NovedadGuardada $guardada = null): ResultadoNovedad
    {
        $contrato = $guardada->contrato ?? $form->contrato;
        if ($guardada !== null && ! (new NominasNovedad($this->db))->esSuyo($guardada)) {
            throw new InvalidNovedad("El contrato $contrato hoy es de otra persona. Las fechas y el tipo de ".lcfirst($form->clase->nombre($guardada->id)).' ya no se pueden cambiar.', 'desde');
        }
        [$desde, $hasta] = [$form->desde->format('Y-m-d'), $form->hasta->format('Y-m-d')];
        $documento = $this->documento($form->clase, $form->tipo, $contrato, $desde, $hasta);
        if ($guardada === null || $guardada->estado === 'S') {
            $this->exigirLibres($form->clase, $form->tipo, $documento, $desde, $hasta, $guardada->id ?? 0);
        }
        $salario = $this->salario($contrato, $desde, $guardada);
        $avisos = [];
        $pago = '';
        if ($form->clase === ClaseNovedad::Vacacion) {
            $vacacion = new Vacacion($form->desde, $form->hasta, Modalidad::from($form->tipo));
            $lineas = $vacacion->lineas($salario);
            $pago = $vacacion->pago();
        } else {
            [$lineas, $avisos] = $this->incapacidad($form, $documento, $salario, $guardada->id ?? 0);
        }

        if ($lineas !== []) {
            array_push($avisos, ...$this->avisos($form, $contrato, $documento, $lineas));
        }
        $meses = (new NominasNovedad($this->db))->meses($form->clase, $contrato)[$contrato] ?? [];
        $tomados = $guardada?->tomados($meses) ?? [];
        foreach ($meses as $periodo => $mes) {
            if ($mes->liquidacion !== null && ! isset($tomados[$periodo]) && array_any($lineas, static fn (LineaNovedad $linea): bool => $linea->periodo() === $periodo && $linea->dias > 0)) {
                $avisos[] = ucfirst(self::mes($periodo)).' ya está en la liquidación '.$mes->liquidacion.', que quitó '.self::dias($mes->descontados).': lo que cambie aquí no la cambia.';
            }
        }

        return new ResultadoNovedad($documento, $salario, $tomados === [] ? $lineas : $this->conTomados($lineas, $tomados, $form, $guardada), $avisos, $pago);
    }

    /**
     * Dos activas de la misma clase no pueden tener los mismos días: se descontarían dos veces.
     *
     * @throws InvalidNovedad
     */
    public function exigirLibres(ClaseNovedad $clase, string $tipo, string $documento, string $desde, string $hasta, int $excepto): void
    {
        $otra = $this->cruzada($clase, $tipo, $documento, $desde, $hasta, $excepto);
        if ($otra !== null) {
            throw new InvalidNovedad($clase->nombre((int) $otra->id).' de esta persona ya '.($clase === ClaseNovedad::Vacacion ? 'tienen' : 'tiene').' esos días: del '.self::corta((string) $otra->fecha_ini).' al '.self::corta((string) $otra->fecha_fin).'.', 'desde');
        }
    }

    /** "diciembre de 2026", de "2026-12". */
    public static function mes(string $periodo): string
    {
        return (new Mes((int) substr($periodo, 0, 4), (int) substr($periodo, 5)))->nombre();
    }

    private static function corta(string $fecha): string
    {
        return (new DateTimeImmutable($fecha))->format('d/m/Y');
    }

    private static function dias(int $dias): string
    {
        return $dias === 1 ? '1 día' : "$dias días";
    }

    /**
     * El de la persona del contrato, que debía estar trabajando en esas fechas. Las compensadas
     * pueden pasar del retiro: son los días que habría descansado.
     *
     * @throws InvalidNovedad
     */
    private function documento(ClaseNovedad $clase, string $tipo, int $contrato, string $desde, string $hasta): string
    {
        $fila = $this->db->table('hum_contratos')->where('id', $contrato)->first(['tercero', 'estado', 'fecha_inicial']) ?? throw new InvalidNovedad("El contrato $contrato no existe.", 'contrato');
        $ingreso = substr((string) $fila->fecha_inicial, 0, 10);
        if ($desde < $ingreso) {
            throw new InvalidNovedad('El contrato '.$contrato.' empezó el '.self::corta($ingreso).': la novedad no puede ser anterior.', 'desde');
        }
        if ($fila->estado === 'TERMINADO') {
            $retiro = (new RetiroRepository($this->db))->fecha($contrato) ?? throw new InvalidNovedad("El contrato $contrato está terminado y no tiene fecha de retiro. Escríbala en su Historial.", 'contrato');
            if (($clase->quitaDias($tipo) ? $hasta : $desde) > $retiro) {
                throw new InvalidNovedad('La persona se retiró el '.self::corta($retiro).': la novedad no puede pasar de ese día.', 'hasta');
            }
        }

        return (string) $fila->tercero;
    }

    private function cruzada(ClaseNovedad $clase, string $tipo, string $documento, string $desde, string $hasta, int $excepto = 0): ?object
    {
        return ! $clase->quitaDias($tipo) ? null : $this->db->table($clase->tabla())
            ->where('doc_funcionario', $documento)->where('estado', 'S')->where($clase->llave(), '<>', $excepto)->where('fecha_ini', '<=', $hasta)->where('fecha_fin', '>=', $desde)
            ->when($clase === ClaseNovedad::Vacacion, static fn (Builder $query) => $query->where('modalidad', '<>', Modalidad::Compensadas->value))
            ->orderBy('fecha_ini')->first([$clase->llave().' as id', 'fecha_ini', 'fecha_fin']);
    }

    /** Una guardada conserva el suyo mientras empiece el mismo año y con el mismo cargo. */
    private function salario(int $contrato, string $desde, ?NovedadGuardada $guardada): float
    {
        if ($guardada !== null && substr($guardada->desde, 0, 4) === substr($desde, 0, 4) && $this->contratos->cargo($contrato, $guardada->desde) === $this->contratos->cargo($contrato, $desde)) {
            return $guardada->salario;
        }
        $salario = $this->contratos->salario($contrato, $desde);

        return $salario > 0 ? $salario : throw new InvalidNovedad('El cargo que tenía esa persona no tiene salario. Escríbalo en Parametrización > Nómina > Nivel salarial.', 'contrato');
    }

    /** @return array{list<LineaNovedad>, list<string>} */
    private function incapacidad(NovedadForm $form, string $documento, float $salario, int $excepto): array
    {
        $licencia = Licencia::from($form->tipo);
        $previos = (new ProrrogaRepository($this->db))->previos($documento, $licencia, $form->desde, $excepto);
        try {
            $filas = (new CalculadoraIncapacidad((new VariablesGeneralesRepository($this->db))->salariosMinimos()))->calcular($licencia, $salario, $form->desde, $form->hasta, $previos['dias']);
        } catch (SinVariablesGenerales $error) {
            throw new InvalidNovedad($error->getMessage(), 'desde');
        }
        $avisos = [];
        if ($previos['dias'] > 0) {
            $avisos[] = "Es prórroga de la incapacidad {$previos['anterior']}: la cuenta sigue desde el día ".($previos['dias'] + 1).'.';
        }
        if (in_array(true, array_column($filas, 'minimo'), true)) {
            $avisos[] = 'El valor del día se subió al del salario mínimo.';
        }
        if ($licencia->acumulaDias() && $previos['dias'] + $form->dias() > Licencia::DIAS_NORMA) {
            $avisos[] = 'Pasa de '.Licencia::DIAS_NORMA.' días. La norma no dice que la entidad siga pagando'.($licencia === Licencia::EnfermedadGeneral ? '; se calculó la mitad' : '').'. Confirme quién la paga.';
        }

        return [array_map(static fn (array $fila): LineaNovedad => new LineaNovedad($fila['vigencia'], $fila['mes'], $fila['porcentaje'], $fila['dias'], $fila['valor_dia']), $filas), $avisos];
    }

    /**
     * @param  list<LineaNovedad>  $lineas
     * @return list<string>
     */
    private function avisos(NovedadForm $form, int $contrato, string $documento, array $lineas): array
    {
        [$desde, $hasta] = [$form->desde->format('Y-m-d'), $form->hasta->format('Y-m-d')];
        $avisos = [];
        $sueldo = array_sum(array_column($lineas, 'dias'));
        if ($sueldo !== $form->dias()) {
            $avisos[] = 'Son '.self::dias($form->dias()).' del calendario y '.self::dias($sueldo).' de sueldo: la nómina tiene meses de 30 días. El 31 no se cuenta y febrero se completa a 30.';
        }
        $cambio = $this->contratos->cambioDeCargo($contrato, $desde, $hasta);
        if ($cambio !== null) {
            $avisos[] = 'La persona cambió de cargo el '.self::corta($cambio).'. Se usa el salario del día en que empieza.';
        }
        $otra = $form->clase->otra();
        $cruzada = $this->cruzada($otra, '', $documento, $desde, $hasta);
        if ($cruzada !== null) {
            $avisos[] = $otra->nombre((int) $cruzada->id).' '.($otra === ClaseNovedad::Vacacion ? 'tienen' : 'tiene').' días en estas fechas, del '.self::corta((string) $cruzada->fecha_ini).' al '.self::corta((string) $cruzada->fecha_fin).': se descontarían dos veces. Si interrumpe las vacaciones, cambie su fecha final.';
        }

        return $avisos;
    }

    /**
     * Los meses ya liquidados quedan como están guardados.
     *
     * @param  list<LineaNovedad>  $lineas
     * @param  array<string, MesDescontado>  $tomados
     * @return list<LineaNovedad>
     *
     * @throws InvalidNovedad si las fechas nuevas les quitan o les ponen días, o cambia el tipo
     */
    private function conTomados(array $lineas, array $tomados, NovedadForm $form, NovedadGuardada $guardada): array
    {
        [$desde, $hasta] = [$form->desde->format('Y-m-d'), $form->hasta->format('Y-m-d')];
        foreach ($tomados as $periodo => $mes) {
            [$primero, $ultimo] = ["$periodo-01", "$periodo-31"];
            $enMes = static fn (string $inicio, string $fin): array => [max($inicio, $primero), min($fin, $ultimo)];
            if ($form->tipo !== $guardada->tipo || $enMes($desde, $hasta) !== $enMes($guardada->desde, $guardada->hasta)) {
                throw self::liquidado($periodo, $mes, $form->tipo !== $guardada->tipo ? 'tipo' : ($desde !== $guardada->desde ? 'desde' : 'hasta'));
            }
        }
        $quedan = array_filter([...$guardada->lineas], static fn (LineaNovedad $linea): bool => isset($tomados[$linea->periodo()]));
        $lineas = [...$quedan, ...array_filter($lineas, static fn (LineaNovedad $linea): bool => ! isset($tomados[$linea->periodo()]))];
        usort($lineas, static fn (LineaNovedad $una, LineaNovedad $otra): int => $una->periodo() <=> $otra->periodo());

        return $lineas;
    }

    public static function liquidado(string $periodo, MesDescontado $mes, string $campo = ''): InvalidNovedad
    {
        return new InvalidNovedad(ucfirst(self::mes($periodo))." ya está en la liquidación {$mes->liquidacion} con estos días. Para cambiarlo, primero hay que anular esa liquidación.", $campo);
    }
}
