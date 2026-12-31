<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Modules\Contratacion\ReporteContratos\AlertaContrato;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\EstadoContrato;

/** Un contrato del Reporte de contratos con las novedades que se le han registrado. */
final readonly class ContratoSeguido
{
    public const string POLIZA = 'Póliza vencida o por vencer';

    public const string ATRASADO = 'Avance atrasado';

    public const string SUSPENSION = 'Suspensión vencida';

    /** Una póliza se avisa con estos días de anticipación. */
    public const int DIAS_POLIZA = EstadoContrato::DIAS_POR_VENCER;

    /** Hay atraso si el plazo va esta cantidad de puntos por encima del avance. */
    private const float ATRASO = 20.0;

    public function __construct(public ContratoReportado $contrato, public HistorialNovedades $novedades)
    {
    }

    public function inicio(): string
    {
        return $this->novedades->inicio($this->contrato->principal->inicio);
    }

    public function terminacion(): string
    {
        return $this->novedades->terminacion($this->contrato->terminacion());
    }

    public function situacion(): SituacionContrato
    {
        $contrato = $this->contrato;

        return SituacionContrato::de(
            EstadoContrato::en($contrato->corte, $contrato->rps !== [], $this->inicio(), $this->terminacion(), $contrato->saldo()),
            $this->novedades,
            $contrato->saldo(),
        );
    }

    /** Los días que faltan para terminar; negativos si ya pasó la fecha. */
    public function diasRestantes(): ?int
    {
        return Fecha::dias($this->contrato->corte, $this->terminacion());
    }

    /** La parte del plazo que ha corrido, de 0 a 100; null si las fechas no sirven. */
    public function plazoCorrido(): ?float
    {
        $total = Fecha::dias($this->inicio(), $this->terminacion());
        $corrido = Fecha::dias($this->inicio(), $this->contrato->corte);
        if ($total === null || $corrido === null || $total < 0) {
            return null;
        }

        return round(max(0.0, min(1.0, ($corrido + 1) / ($total + 1))) * 100, 1);
    }

    /** La dependencia del primer rubro de sus RP: su código, o vacío sin RP. */
    public function dependencia(): string
    {
        return (string) (array_key_first($this->contrato->dependencias()) ?? '');
    }

    /**
     * Lo que conviene revisar: las alertas del Reporte de contratos y las del seguimiento.
     *
     * @return list<array{nombre: string, explicacion: string}>
     */
    public function alertas(): array
    {
        $alertas = array_map(static fn (AlertaContrato $alerta): array => ['nombre' => $alerta->value, 'explicacion' => $alerta->explicacion()], $this->contrato->alertas());
        $corte = $this->contrato->corte;
        $situacion = $this->situacion();
        if ($situacion->estaActivo()) {
            foreach ($this->novedades->polizas() as $poliza) {
                $dias = Fecha::dias($corte, $poliza->hasta);
                if ($dias !== null && $dias <= self::DIAS_POLIZA) {
                    $alertas[] = ['nombre' => self::POLIZA, 'explicacion' => "La póliza {$poliza->numero} ".($dias < 0 ? 'venció' : 'vence').' el '.Fecha::mostrar($poliza->hasta).'.'];
                }
            }
        }
        $avance = $this->novedades->avance();
        $plazo = $this->plazoCorrido();
        if ($situacion->estaActivo() && $avance !== null && $plazo !== null && $plazo - $avance >= self::ATRASO) {
            $alertas[] = ['nombre' => self::ATRASADO, 'explicacion' => 'Ha corrido el '.self::porcentaje($plazo).' del plazo y el último informe reporta '.self::porcentaje($avance).' de avance.'];
        }
        $suspension = $situacion === SituacionContrato::Suspendido ? $this->novedades->ultima(TipoNovedad::Suspension) : null;
        if ($suspension !== null && $suspension->hasta < $corte) {
            $alertas[] = ['nombre' => self::SUSPENSION, 'explicacion' => 'Debía reiniciar el '.Fecha::mostrar($suspension->hasta).' y no se ha registrado el reinicio.'];
        }

        return $alertas;
    }

    /**
     * Los nombres de todas, para el filtro.
     *
     * @return list<string>
     */
    public static function nombresAlertas(): array
    {
        return [self::POLIZA, self::ATRASADO, self::SUSPENSION, ...array_column(AlertaContrato::cases(), 'value')];
    }

    /**
     * Una fila de Buscar.
     *
     * @return array<string, mixed>
     */
    public function toRow(): array
    {
        $contrato = $this->contrato;

        return [
            'id' => $contrato->principal->id,
            'numero' => $contrato->numero(),
            'vigencia' => $contrato->principal->vigencia,
            'tipo' => $contrato->tipo(),
            'modalidad' => $contrato->principal->nombreModalidad,
            'contratista' => $contrato->principal->contratista,
            'documento' => $contrato->principal->documento,
            'objeto' => $contrato->principal->objeto,
            'supervisor' => $contrato->supervisor()->nombreSupervisor,
            'inicio' => $this->inicio(),
            'terminacion' => $this->terminacion(),
            'dias' => $this->diasRestantes(),
            'situacion' => $this->situacion()->value,
            'plazo' => $this->plazoCorrido(),
            'avance' => $this->novedades->avance(),
            'ejecutado' => $contrato->porcentajeEjecutado(),
            'alertas' => array_values(array_unique(array_column($this->alertas(), 'nombre'))),
            ...$contrato->cifras(),
        ];
    }

    private static function porcentaje(float $valor): string
    {
        return str_replace('.', ',', (string) $valor).' %';
    }
}
