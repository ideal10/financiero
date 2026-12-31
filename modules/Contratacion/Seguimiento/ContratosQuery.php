<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Illuminate\Database\Connection;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;

/**
 * Los contratos del Reporte de contratos (ReporteContratosQuery), para que los
 * dos digan lo mismo, cada uno con las novedades que se le han registrado.
 */
final readonly class ContratosQuery
{
    public const string TABLA = 'contratacion_novedades';

    /** Antes de cualquier contrato: aquí se leen todos y se filtra después. */
    private const string DESDE_SIEMPRE = '1900-01-01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $corte  aaaa-mm-dd: todo es el de ese día
     * @return list<ContratoSeguido>  del más nuevo al más viejo
     */
    public function todos(string $corte): array
    {
        $contratos = (new ReporteContratosQuery($this->db))->reporte(new FiltrosReporteContratos(self::DESDE_SIEMPRE, $corte, clase: FiltrosReporteContratos::TODOS))->contratos;

        return $this->conNovedades($contratos, $corte);
    }

    /**
     * Los de un tercero, sin sus RP: sirven sus fechas y sus novedades, no su
     * situación ni sus cifras.
     *
     * @return list<ContratoSeguido>
     */
    public function delTercero(string $documento, string $corte): array
    {
        $contratos = (new ReporteContratosQuery($this->db))->delTercero($documento, $corte);

        return $contratos === [] ? [] : $this->conNovedades($contratos, $corte);
    }

    /**
     * @param  list<ContratoReportado>  $contratos
     * @return list<ContratoSeguido>
     */
    private function conNovedades(array $contratos, string $corte): array
    {
        $novedades = $this->novedades();

        return array_map(static function (ContratoReportado $contrato) use ($novedades, $corte): ContratoSeguido {
            // Una novedad pudo registrarse cuando la adición todavía se veía como otro contrato.
            $suyas = array_merge(...array_map(static fn (int $registro): array => $novedades[$registro] ?? [], self::registros($contrato)));

            return new ContratoSeguido($contrato, (new HistorialNovedades($suyas))->hasta($corte));
        }, $contratos);
    }

    /**
     * El contrato de un registro, también si es el de una de sus adiciones.
     */
    public function delRegistro(int $id, string $corte): ?ContratoSeguido
    {
        return array_find($this->todos($corte), static fn (ContratoSeguido $seguido): bool => in_array($id, self::registros($seguido->contrato), true));
    }

    /**
     * Los id del contrato, sus adiciones y sus repetidos.
     *
     * @return list<int>
     */
    public static function registros(ContratoReportado $contrato): array
    {
        return array_map(static fn (RegistroLeido $registro): int => $registro->id, [$contrato->principal, ...$contrato->adiciones, ...$contrato->repetidos]);
    }

    /**
     * Mientras no corra la migración (corre al iniciar sesión) no hay ninguna.
     *
     * @return array<int, list<Novedad>>  por registro
     */
    private function novedades(): array
    {
        if (! $this->db->getSchemaBuilder()->hasTable(self::TABLA)) {
            return [];
        }

        return $this->db->table(self::TABLA)->orderBy('fecha')->orderBy('id')->get()->map(Novedad::fromRow(...))->groupBy('registro')->map(static fn ($suyas): array => $suyas->all())->all();
    }
}
