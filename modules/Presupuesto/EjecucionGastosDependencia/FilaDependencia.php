<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * Una fila de la ejecución de una dependencia: una cuenta mayor o un nivel
 * del programático (tipo A, la suma de los rubros que tiene debajo) o un
 * rubro (tipo C).
 */
final readonly class FilaDependencia
{
    public const string MAYOR = 'A';

    public const string RUBRO = 'C';

    public const string CUENTA = 'cuenta';

    public const string SECTOR = 'sector';

    public const string PROGRAMA = 'programa';

    public const string SUBPROGRAMA = 'subprograma';

    public const string PRODUCTO = 'producto';

    public const string PROGRAMATICO = 'programatico';

    public const string PROYECTO = 'proyecto';

    public function __construct(
        public string $clase,
        public string $tipo,
        public string $nivel,
        public int $profundidad,
        public string $codigo,
        public string $nombre,
        public ValoresDependencia $valores,
        public ?RubroDependencia $rubro = null,
        public string $nombreFuente = '',
    ) {
    }

    public function esRubro(): bool
    {
        return $this->tipo === self::RUBRO;
    }

    /**
     * Lo que la pantalla necesita: las partes del rubro y las columnas del
     * periodo (ValoresDependencia::pantalla()).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clase' => $this->clase,
            'tipo' => $this->tipo,
            'nivel' => $this->nivel,
            'profundidad' => $this->profundidad,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'fuente' => $this->rubro->fuente ?? '',
            'nombre_fuente' => $this->nombreFuente,
            'dependencia' => $this->rubro->dependencia ?? '',
            'vigencia_gasto' => $this->rubro->vigenciaGasto ?? '',
            'medio_pago' => $this->rubro->medioPago ?? '',
            'cuenta' => $this->rubro->cuenta ?? '',
            'programatico' => $this->rubro->programatico ?? '',
            'bpim' => $this->rubro->bpim ?? '',
            'meta' => $this->rubro->meta ?? '',
            'rubro' => $this->rubro?->original() ?? '',
            'alerta' => $this->valores->alerta(),
            'valores' => $this->valores->pantalla(),
        ];
    }
}
