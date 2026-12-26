<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Lo que debe cumplir una solicitud de CDP con los certificados de proyecto de
 * los que salen sus rubros. Se usa dentro de la transacción que la guarda.
 */
final readonly class RevisionCertificados
{
    public function __construct(private CertificadosProyectoQuery $certificados)
    {
    }

    /**
     * Cada certificado está vigente y es del año de la solicitud, el rubro es
     * suyo y no se pide más de lo que le queda por solicitar.
     *
     * @param  list<LineaSolicitud>  $lineas
     * @param  int|null  $solicitud  la que se edita: lo suyo no cuenta como pedido
     *
     * @throws InvalidSolicitudCdp
     */
    public function revisar(array $lineas, string $fecha, string $vigencia, ?int $solicitud = null): void
    {
        $lineas = array_filter($lineas, static fn (LineaSolicitud $linea): bool => $linea->certificate !== 0);
        $certificados = $this->certificados->deIds(array_column($lineas, 'certificate'), $solicitud, bloquear: true);
        $pedido = [];
        foreach ($lineas as $linea) {
            $certificado = $certificados[$linea->certificate] ?? throw new InvalidSolicitudCdp('Uno de los certificados de proyecto no existe. Quítelo de la solicitud.');
            $nombre = "certificado de proyecto {$certificado->consecutivo}";
            if (! $certificado->vigente) {
                throw new InvalidSolicitudCdp("El {$nombre} está anulado. Quítelo de la solicitud.");
            }
            if ($certificado->vigencia !== $vigencia) {
                throw new InvalidSolicitudCdp("El {$nombre} es de {$certificado->vigencia} y la solicitud es de {$vigencia}.");
            }
            $llave = $linea->budgetKey();
            $descripcion = "{$linea->project} / {$linea->program} - {$linea->source}";
            $rubro = $certificado->rubros[$llave] ?? throw new InvalidSolicitudCdp("El {$nombre} no tiene el rubro {$descripcion}.");
            $suma = $pedido[$certificado->id][$llave] = round(($pedido[$certificado->id][$llave] ?? 0.0) + $linea->value, 2);
            if ($suma > $rubro->porSolicitar() + 0.001) {
                throw new InvalidSolicitudCdp("Al {$nombre} le quedan $".number_format($rubro->porSolicitar(), 2)." por solicitar del rubro {$descripcion} y se piden $".number_format($suma, 2).'.');
            }
        }
        self::fechaDesde($certificados, $fecha);
    }

    /**
     * @param  list<int|string>  $ids  los certificados de una solicitud cuyos rubros no cambian; 0 es ninguno
     *
     * @throws InvalidSolicitudCdp
     */
    public function revisarFecha(array $ids, string $fecha): void
    {
        self::fechaDesde($this->certificados->deIds(array_map(intval(...), $ids)), $fecha);
    }

    /**
     * @param  array<int, CertificadoParaSolicitud>  $certificados
     */
    private static function fechaDesde(array $certificados, string $fecha): void
    {
        foreach ($certificados as $certificado) {
            if ($fecha < $certificado->fecha) {
                throw new InvalidSolicitudCdp("La fecha de la solicitud no puede ser anterior a la del certificado de proyecto {$certificado->consecutivo} (".implode('/', array_reverse(explode('-', $certificado->fecha))).').');
            }
        }
    }
}
