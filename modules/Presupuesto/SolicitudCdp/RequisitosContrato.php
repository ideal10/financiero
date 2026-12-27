<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Lo que un contrato necesita antes de pedir su CDP: el certificado del plan
 * anual de adquisiciones y, si es de inversión, los de proyecto. Un acto
 * administrativo no los exige. Si al certificado del plan no le alcanza el
 * valor, solo sigue cuando el usuario aceptó justo lo que falta; si un rubro de
 * inversión no sale de un certificado de proyecto, cuando aceptó seguir sin él.
 * Se usa dentro de la transacción que guarda la solicitud; los rubros de cada certificado de proyecto los revisa
 * RevisionCertificados.
 */
final readonly class RequisitosContrato
{
    public function __construct(private CertificadosPaaQuery $certificados)
    {
    }

    /**
     * @param  int|null  $solicitud  la que se edita: lo suyo no cuenta como pedido
     * @param  int  $amarrado  el certificado que ya tiene la que se edita; ese puede no tener nada por solicitar
     * @return CertificadoPaaParaSolicitud|null  null si es por acto administrativo
     *
     * @throws InvalidSolicitudCdp
     */
    public function revisar(NuevaSolicitudCdp $pedido, string $vigencia, ?int $solicitud = null, int $amarrado = 0): ?CertificadoPaaParaSolicitud
    {
        if ($pedido->documentType !== NuevaSolicitudCdp::CONTRACT) {
            return null;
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
        if ($certificado->porSolicitar() === 0.0 && $certificado->id !== $amarrado) {
            throw new InvalidSolicitudCdp("El {$nombre} ya se solicitó completo. Escoja otro.");
        }
        // Se compara con lo aceptado, no con un sí: otra solicitud pudo tomar valor mientras tanto.
        $faltante = $certificado->faltante($pedido->total());
        if ($faltante > 0 && abs($faltante - $pedido->acceptedShortfall) > 0.001) {
            throw new InvalidSolicitudCdp("Al {$nombre} le quedan $".number_format($certificado->porSolicitar(), 2).' por solicitar y se piden $'.number_format($pedido->total(), 2).'. Modifique primero el plan anual de adquisiciones, o acepte continuar por menor valor.');
        }
        $suelto = $pedido->uncertifiedLines()[0] ?? null;
        if ($suelto !== null && ! $pedido->acceptedUncertified) {
            throw new InvalidSolicitudCdp("El rubro {$suelto->project} / {$suelto->program} - {$suelto->source} no sale de un certificado de proyecto. Solicite primero el certificado del banco de proyectos en Planeación, o acepte continuar sin él.");
        }

        return $certificado;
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
