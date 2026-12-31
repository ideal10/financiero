<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use Modules\GestionHumana\Incapacidad\Licencia;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Vacacion\Modalidad;

/**
 * Las novedades con fechas, que quitan días de sueldo. Se guardan igual en tablas distintas:
 * aquí está en qué se diferencian. Su valor es su dirección en el menú de nómina.
 */
enum ClaseNovedad: string
{
    case Vacacion = 'vacaciones';
    case Incapacidad = 'incapacidades';

    public function tabla(): string
    {
        return $this === self::Vacacion ? 'hum_vacaciones' : 'hum_incapacidades';
    }

    public function llave(): string
    {
        return $this === self::Vacacion ? 'num_vaca' : 'num_inca';
    }

    public function tablaDetalle(): string
    {
        return $this->tabla().'_det';
    }

    public function columnaDias(): string
    {
        return $this === self::Vacacion ? 'dias_vaca' : 'dias_inca';
    }

    /** La columna de la modalidad o de la licencia. */
    public function columnaTipo(): string
    {
        return $this === self::Vacacion ? 'modalidad' : 'tipo_inca';
    }

    /** Los días que les quitó al sueldo la preliquidación, en hum_novedadespagos. */
    public function columnaNomina(): string
    {
        return $this === self::Vacacion ? 'dias_vacaciones' : 'dias_incapacidad';
    }

    /** @return array<string, string>  los textos que se escriben: columna => nombre */
    public function textos(): array
    {
        return $this === self::Vacacion ? ['num_resolucion' => 'Resolución'] : ['cod_inca_n' => 'Código EPS', 'cod_inca_a' => 'Código EPS anterior'];
    }

    /** @return array<string, string>  nombre por valor */
    public function tipos(): array
    {
        return $this === self::Vacacion ? Modalidad::opciones() : Licencia::opciones();
    }

    public function otra(): self
    {
        return $this === self::Vacacion ? self::Incapacidad : self::Vacacion;
    }

    public function auditoria(): NovedadNomina
    {
        return $this === self::Vacacion ? NovedadNomina::Vacacion : NovedadNomina::Incapacidad;
    }

    /** El nombre de la función en el reporte de auditoría. */
    public function funcion(): string
    {
        return $this === self::Vacacion ? 'Novedad de vacaciones' : 'Novedad de incapacidades';
    }

    /** @return list<ConceptoNorma> */
    public function normas(): array
    {
        return $this === self::Vacacion ? [ConceptoNorma::Vacaciones, ConceptoNorma::IndemnizacionVacaciones] : [ConceptoNorma::Incapacidades];
    }

    /** "Las vacaciones 5", "La incapacidad 5". */
    public function nombre(int $id): string
    {
        return ($this === self::Vacacion ? 'Las vacaciones ' : 'La incapacidad ').$id;
    }

    /** Si las de ese tipo quitan días de sueldo: las compensadas no, porque la persona sigue trabajando. */
    public function quitaDias(string $tipo): bool
    {
        return $tipo !== Modalidad::Compensadas->value;
    }
}
