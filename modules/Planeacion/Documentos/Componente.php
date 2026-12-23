<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

/**
 * Un proyecto de una solicitud o de un certificado, con lo que se tomó de él:
 * indicadores, actividades, metas y fuentes.
 *
 * @phpstan-type Fuente array{codigo: string, nombre: string, medioPago: string, valor: float}
 * @phpstan-type Meta array{codigo: string, nombre: string, programada: string, certificada: string, fuentes: list<Fuente>}
 * @phpstan-type Indicador array{codigo: string, nombre: string, actividades: list<string>, metas: list<Meta>}
 */
final readonly class Componente
{
    /**
     * @param  list<Indicador>  $indicadores
     */
    public function __construct(
        public string $bpin,
        public string $objeto,
        public string $sector,
        public string $programa,
        public float $total,
        public array $indicadores,
    ) {
    }

    /**
     * @param  array<string, mixed>  $fila  un elemento de `detalle`, como lo arman los modelos de solicitud y certificado
     */
    public static function fromRow(array $fila): self
    {
        $indicadores = [];
        foreach ($fila['indicadores_seleccionados'] ?? [] as $indicador) {
            $metas = [];
            foreach ($indicador['metas_seleccionadas'] ?? [] as $meta) {
                $fuentes = [];
                foreach ($meta['fuentes_seleccionadas'] ?? [] as $fuente) {
                    $fuentes[] = [
                        'codigo' => (string) $fuente['codigo'],
                        'nombre' => (string) $fuente['nombre'],
                        'medioPago' => (string) $fuente['medio_pago'],
                        'valor' => (float) $fuente['valor'],
                    ];
                }
                $metas[] = [
                    'codigo' => (string) $meta['codigo'],
                    'nombre' => (string) $meta['nombre'],
                    'programada' => (string) ($meta['cantidad_programada'] ?? ''),
                    'certificada' => (string) ($meta['cantidad'] ?? ''),
                    'fuentes' => $fuentes,
                ];
            }
            $indicadores[] = [
                'codigo' => CodigoCcpet::conPuntos((string) $indicador['codigo']),
                'nombre' => (string) $indicador['nombre'],
                'actividades' => array_map(static fn (array $actividad): string => (string) $actividad['descripcion'], array_values($indicador['actividades'] ?? [])),
                'metas' => $metas,
            ];
        }

        return new self(
            (string) ($fila['bpin'] ?? ''),
            (string) ($fila['objeto'] ?? ''),
            ($fila['sector']['codigo'] ?? '').' - '.($fila['sector']['nombre'] ?? ''),
            CodigoCcpet::conPuntos((string) ($fila['programa']['codigo'] ?? '')).' - '.($fila['programa']['nombre'] ?? ''),
            (float) ($fila['total_proyecto'] ?? 0),
            $indicadores,
        );
    }
}
