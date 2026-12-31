<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

/** Los contratos de un tercero en un periodo, listos para la pantalla y el PDF. */
final readonly class CertificadoContratos
{
    public const string TITULO = 'Certificado de contratos por tercero';

    /**
     * @param  list<ContratoCertificado>  $contratos
     */
    public function __construct(
        public FiltrosCertificado $filtros,
        public Contratista $contratista,
        public array $contratos,
    ) {
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (ContratoCertificado $contrato): float => $contrato->valor, $this->contratos)), 2);
    }

    public function nombreArchivo(): string
    {
        return 'certificado_contratos_'.preg_replace('/[^a-zA-Z0-9_-]/', '', $this->contratista->documento).'.pdf';
    }

    /**
     * @return array{tercero: array{documento: string, nombre: string, identificacion: string}, contratos: list<array<string, mixed>>, total: float}
     */
    public function toArray(): array
    {
        return [
            'tercero' => [
                'documento' => $this->contratista->documento,
                'nombre' => $this->contratista->nombre,
                'identificacion' => $this->contratista->sigla().' '.$this->contratista->numero(),
            ],
            'contratos' => array_map(static fn (ContratoCertificado $contrato): array => $contrato->toArray(), $this->contratos),
            'total' => $this->total(),
        ];
    }
}
