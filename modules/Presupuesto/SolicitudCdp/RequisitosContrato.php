<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Lo que un contrato necesita antes de pedir su CDP: el certificado del plan
 * anual de adquisiciones y, si es de inversión, los de proyecto. Un acto
 * administrativo no los exige. Se usa dentro de la transacción que guarda la
 * solicitud; los rubros de cada certificado de proyecto los revisa
 * RevisionCertificados.
 */
final readonly class RequisitosContrato
{
    public function __construct(private CertificadosPaaQuery $certificados)
    {
    }

    /**
     * @param  int|null  $solicitud  la que se edita: lo suyo no cuenta como pedido
     * @return int  `contraplancompras.id` del certificado; 0 si es por acto administrativo
     *
     * @throws InvalidSolicitudCdp
     */
    public function revisar(NuevaSolicitudCdp $pedido, string $vigencia, ?int $solicitud = null): int
    {
        if ($pedido->documentType !== NuevaSolicitudCdp::CONTRACT) {
            return 0;
        }
        $certificado = $this->certificados->deId($pedido->procurementCertificateId, $solicitud, bloquear: true)
            ?? throw new InvalidSolicitudCdp('El certificado del plan de adquisiciones no existe. Escoja otro.');
        $nombre = "certificado del plan de adquisiciones {$certificado->consecutivo}";
        if (! $certificado->vigente) {
            throw new InvalidSolicitudCdp("El {$nombre} está anulado. Escoja otro.");
        }
        if ($certificado->vigencia !== $vigencia) {
            throw new InvalidSolicitudCdp("El {$nombre} es de {$certificado->vigencia} y la solicitud es de {$vigencia}.");
        }
        if ($certificado->paaId === 0) {
            throw new InvalidSolicitudCdp("El {$nombre} es del código {$certificado->paaCodigo}, que ya no está en el plan.");
        }
        self::fechaDesde($certificado, $pedido->requestDate);
        if ($pedido->total() > $certificado->porSolicitar() + 0.001) {
            throw new InvalidSolicitudCdp("Al {$nombre} le quedan $".number_format($certificado->porSolicitar(), 2).' por solicitar y se piden $'.number_format($pedido->total(), 2).'.');
        }
        foreach ($pedido->lines as $linea) {
            if ($linea->certificate === 0 && $linea->isInvestment() && $linea->expenseValidity === CertificadosProyectoQuery::VIGENCIA_GASTO) {
                throw new InvalidSolicitudCdp("Un contrato de inversión necesita certificado de proyecto: el rubro {$linea->project} / {$linea->program} - {$linea->source} no sale de ninguno.");
            }
        }

        return $certificado->paaId;
    }

    /**
     * @param  int  $certificado  el de una solicitud de la que solo cambia la fecha; 0 es ninguno
     *
     * @throws InvalidSolicitudCdp
     */
    public function revisarFecha(int $certificado, string $fecha): void
    {
        $certificado = $this->certificados->deId($certificado, bloquear: true);
        if ($certificado !== null) {
            self::fechaDesde($certificado, $fecha);
        }
    }

    private static function fechaDesde(CertificadoPaaParaSolicitud $certificado, string $fecha): void
    {
        if ($fecha < $certificado->fecha) {
            throw new InvalidSolicitudCdp("La fecha de la solicitud no puede ser anterior a la del certificado del plan de adquisiciones {$certificado->consecutivo} (".implode('/', array_reverse(explode('-', $certificado->fecha))).').');
        }
    }
}
