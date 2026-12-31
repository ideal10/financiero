<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

/** Una fila de Vacaciones o de Incapacidades > Buscar. */
final readonly class NovedadEncontrada
{
    public const array ESTADOS = ['S' => 'Activa', 'N' => 'Inactiva'];

    /**
     * @param  string  $textos  la resolución o los códigos de la EPS
     * @param  bool  $difiere  si la nómina de alguno de sus meses descontó otros días
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public int $contrato,
        public string $documento,
        public string $nombre,
        public string $tipo,
        public string $nombreTipo,
        public string $textos,
        public string $desde,
        public string $hasta,
        public int $dias,
        public float $valor,
        public string $estado,
        public bool $difiere,
    ) {
    }

    /** @return array<string, int|float|string|bool>  como la muestra la pantalla */
    public function fila(): array
    {
        return [
            'id' => $this->id, 'fecha' => $this->fecha, 'contrato' => $this->contrato, 'documento' => $this->documento, 'nombre' => $this->nombre, 'tipo' => $this->nombreTipo, 'textos' => $this->textos,
            'desde' => $this->desde, 'hasta' => $this->hasta, 'dias' => $this->dias, 'valor' => $this->valor, 'estado' => $this->estado, 'difiere' => $this->difiere,
        ];
    }
}
