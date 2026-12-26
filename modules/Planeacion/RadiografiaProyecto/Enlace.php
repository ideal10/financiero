<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

/**
 * Una pantalla donde se arregla un hallazgo o se ve un documento, y la opción
 * del menú que da el permiso para abrirla.
 */
final readonly class Enlace
{
    private const string PROCESOS = 'planeacion/procesos/';

    private const string PRESUPUESTO = 'presupuesto/procesos/';

    /**
     * @param  string  $ruta  sin la barra del comienzo
     */
    public function __construct(public string $texto, public string $ruta, public string $opcion)
    {
    }

    public static function banco(int $proyecto): self
    {
        return new self('Corregir en el banco de proyectos', self::PROCESOS.'banco-proyectos/ver/'.$proyecto, self::PROCESOS.'banco-proyectos/buscar');
    }

    public static function crearProyecto(): self
    {
        return new self('Crear el proyecto en el banco', self::PROCESOS.'banco-proyectos/crear', self::PROCESOS.'banco-proyectos/buscar');
    }

    public static function inscribir(): self
    {
        return new self('Inscribir el proyecto', self::PROCESOS.'inscripcion-proyecto/crear', self::PROCESOS.'inscripcion-proyecto/buscar');
    }

    public static function solicitud(int $numero): self
    {
        return new self("Abrir la solicitud {$numero}", self::PROCESOS."solicitud-proyecto/ver/{$numero}", self::PROCESOS.'solicitud-proyecto/crear');
    }

    public static function certificar(int $solicitud): self
    {
        return new self("Certificar la solicitud {$solicitud}", self::PROCESOS."certificado-proyecto/crear?solicitud={$solicitud}", self::PROCESOS.'certificado-proyecto/buscar');
    }

    public static function certificado(int $consecutivo, string $vigencia): self
    {
        return new self("Abrir el certificado {$consecutivo}", self::PROCESOS."certificado-proyecto/ver/{$consecutivo}/{$vigencia}", self::PROCESOS.'certificado-proyecto/buscar');
    }

    /** @param  int  $acto  su id; 0 para una nueva */
    public static function modificacion(bool $planeacion, int $tipo, int $acto, string $texto): self
    {
        $base = $planeacion ? self::PROCESOS.'modificacion-proyecto' : self::PRESUPUESTO.'modificacion-programacion-presupuestal';

        return new self($texto, $acto > 0 ? "{$base}/ver/{$tipo}/{$acto}" : "{$base}/crear", "{$base}/crear");
    }

    public static function documento(string $clase, string $numero, string $vigencia): ?self
    {
        $consulta = '?vigencia='.rawurlencode($vigencia);
        $id = rawurlencode($numero);

        return match ($clase) {
            DocumentoEjecucion::CDP => new self("Abrir el CDP {$numero}", self::PRESUPUESTO."cdp/ver/{$id}{$consulta}", self::PRESUPUESTO.'cdp/menu'),
            DocumentoEjecucion::RP => new self("Abrir el RP {$numero}", self::PRESUPUESTO."registro-presupuestal/ver/{$id}{$consulta}", self::PRESUPUESTO.'registro-presupuestal/menu'),
            DocumentoEjecucion::OBLIGACION => new self("Abrir la obligación {$numero}", "tesoreria/pagos/obligaciones/ver/{$id}", 'tesoreria/pagos/obligaciones/crear'),
            DocumentoEjecucion::EGRESO => new self("Abrir el egreso {$numero}", "tesoreria/pagos/egresos/ver/{$id}", 'tesoreria/pagos/egresos/crear'),
            default => null,
        };
    }
}
