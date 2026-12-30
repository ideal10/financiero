<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Certificado;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\Mes;

/**
 * Lo que certifica la entidad sobre un contrato en una fecha. Se guarda así al expedirlo:
 * el PDF de un certificado no cambia aunque después cambie el contrato.
 */
final readonly class CertificadoLaboral
{
    private const int MAX_FUNCIONES = 6000;

    private const int MAX_DIRIGIDO = 200;

    /**
     * @param  int  $numero  0 si no se ha expedido
     * @param  string  $identificacion  "cédula de ciudadanía 123"
     * @param  string|null  $retiro  el último día trabajado; null si sigue vinculado
     * @param  float|null  $salario  el mensual; null si no se certifica
     * @param  list<string>  $funciones
     */
    public function __construct(
        public int $numero,
        public int $contrato,
        public string $fecha,
        public string $nombre,
        public string $identificacion,
        public TipoVinculacion $vinculacion,
        public TipoContrato $tipoContrato,
        public int $cargoId,
        public string $cargo,
        public string $dependencia,
        public string $ingreso,
        public ?string $retiro,
        public ?float $salario,
        public string $dirigidoA = '',
        public array $funciones = [],
    ) {
    }

    /**
     * El mismo, con lo que se escoge al expedirlo.
     *
     * @param  string  $funciones  una por renglón
     *
     * @throws InvalidCertificado si un texto es muy largo o se pide un salario que no hay
     */
    public function con(bool $conSalario, string $dirigidoA, string $funciones): self
    {
        $dirigidoA = trim((string) preg_replace('/\s+/u', ' ', $dirigidoA));
        if (mb_strlen($dirigidoA) > self::MAX_DIRIGIDO) {
            throw new InvalidCertificado('"Dirigido a" admite hasta '.self::MAX_DIRIGIDO.' letras.');
        }
        if (mb_strlen($funciones) > self::MAX_FUNCIONES) {
            throw new InvalidCertificado('Las funciones admiten hasta '.number_format(self::MAX_FUNCIONES, 0, ',', '.').' letras.');
        }
        if ($conSalario && ($this->salario ?? 0.0) <= 0.0) {
            throw new InvalidCertificado('El cargo no tiene salario en Nivel salarial. Escríbalo allá o quite el salario del certificado.');
        }
        $lista = array_values(array_filter(array_map(self::sinVineta(...), preg_split('/\R/u', $funciones) ?: []), static fn (string $linea): bool => $linea !== ''));

        return new self(...[...get_object_vars($this), 'salario' => $conSalario ? $this->salario : null, 'dirigidoA' => $dirigidoA, 'funciones' => $lista]);
    }

    /** El número que sale en el certificado y en la lista. */
    public function conNumero(int $numero): self
    {
        return new self(...[...get_object_vars($this), 'numero' => $numero]);
    }

    /**
     * Lo que certifica, en frases. El cargo va aparte de las fechas porque un contrato puede
     * cambiar de cargo y el sistema solo guarda el último.
     *
     * @return list<string>
     */
    public function parrafos(): array
    {
        $activo = $this->retiro === null;
        $tiempo = $activo
            ? 'está al servicio de esta entidad desde el '.self::fechaLarga($this->ingreso)
            : 'estuvo al servicio de esta entidad desde el '.self::fechaLarga($this->ingreso).' hasta el '.self::fechaLarga($this->retiro);
        $cargo = ($activo ? 'Su cargo actual es ' : 'Su último cargo fue ').$this->cargo.($this->dependencia === '' ? '' : ', en '.$this->dependencia);
        $parrafos = ["{$this->nombre}, con {$this->identificacion}, {$tiempo}, {$this->vinculo()}.", $cargo.'.'];
        if ($this->salario !== null) {
            $concepto = $this->vinculacion === TipoVinculacion::Aprendiz ? 'apoyo de sostenimiento mensual' : 'asignación básica mensual';
            $parrafos[] = ($activo ? 'Su ' : 'Su última ').$concepto.($activo ? ' es de $' : ' fue de $').number_format($this->salario, 0, '.', ',').'.';
        }

        return $parrafos;
    }

    public static function fechaLarga(string $fecha): string
    {
        $dia = new DateTimeImmutable($fecha);

        return $dia->format('j').' de '.Mes::de($dia)->nombre();
    }

    /** Quita el número o el guion con que venga: el PDF las numera. */
    private static function sinVineta(string $linea): string
    {
        return trim((string) preg_replace('/^\s*(?:\d+\s*[.)-]+|[-*•])\s+/u', '', $linea));
    }

    private function vinculo(): string
    {
        return match ($this->vinculacion) {
            TipoVinculacion::TrabajadorOficial => 'como trabajador oficial, con contrato de trabajo a término '.mb_strtolower($this->tipoContrato->nombre()),
            TipoVinculacion::EleccionPopular => 'por elección popular',
            TipoVinculacion::Aprendiz => 'con contrato de aprendizaje',
            default => 'como empleado público',
        };
    }
}
