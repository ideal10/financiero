<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use DateTimeImmutable;
use Modules\Presupuesto\ActoAdministrativo\TipoActo;

/**
 * Los datos del formulario de una constitución, ya revisados. Los valores no
 * vienen del formulario: ConstitucionRecorder los vuelve a leer y solo compara
 * el total que se vio en pantalla.
 */
final readonly class NuevaConstitucion
{
    private const int LARGO_MINIMO = 10;

    private const int LARGO_CONCEPTO = 1000;

    private const int LARGO_TEXTO = 500;

    private const int LARGO_NOMBRE = 150;

    /**
     * @param  array<string, string>  $justificaciones  por la llave de la línea elegida ('' si no lleva)
     */
    public function __construct(
        public TipoConstitucion $tipo,
        public PlazoConstitucion $plazo,
        public string $fecha,
        public TipoActo $tipoActo,
        public string $numeroActo,
        public string $concepto,
        public string $motivoExtemporanea,
        public string $ordenador,
        public string $ordenadorCargo,
        public string $responsable,
        public string $responsableCargo,
        public array $justificaciones,
        public float $total,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  el formulario; `lineas` es un JSON `[{"llave", "justificacion"}]`
     * @param  string  $hoy  aaaa-mm-dd
     *
     * @throws InvalidConstitucion
     */
    public static function desde(TipoConstitucion $tipo, array $entrada, string $hoy): self
    {
        $texto = static fn (string $clave): string => self::limpio($entrada[$clave] ?? '');
        $vigencia = $texto('vigencia');
        if (preg_match('/^\d{4}$/', $vigencia) !== 1) {
            throw new InvalidConstitucion('Seleccione la vigencia que se cierra.', ['vigencia' => ['Seleccione la vigencia.']]);
        }
        $plazo = new PlazoConstitucion($vigencia);
        if (! $plazo->abierto($hoy)) {
            throw new InvalidConstitucion("La vigencia {$vigencia} no ha terminado: se constituye desde el 31 de diciembre, cuando sus saldos ya no cambian.");
        }

        $errores = [];
        $fecha = $texto('fecha');
        if (! self::esFecha($fecha)) {
            $errores['fecha'][] = 'La fecha no es válida.';
        } elseif ($fecha < $plazo->corte || $fecha > $plazo->fenece) {
            $errores['fecha'][] = 'La fecha debe estar entre el '.LineaConstitucion::fecha($plazo->corte).' y el '.LineaConstitucion::fecha($plazo->fenece).'.';
        } elseif ($fecha > $hoy) {
            $errores['fecha'][] = 'La fecha no puede ser posterior a hoy.';
        }
        $motivo = $texto('motivo_extemporanea');
        $extemporanea = ! isset($errores['fecha']) && $plazo->extemporanea($fecha);
        if ($extemporanea && ! self::largoValido($motivo, self::LARGO_TEXTO)) {
            $errores['motivo_extemporanea'][] = 'Explique por qué se constituye después del '.LineaConstitucion::fecha($plazo->limite).' (de 10 a 500 caracteres).';
        }
        $tipoActo = TipoActo::tryFrom((int) $texto('tipo_acto'));
        if ($tipoActo === null) {
            $errores['tipo_acto'][] = 'Seleccione el tipo de acto.';
        }
        $numero = $texto('numero_acto');
        if ($numero === '' || mb_strlen($numero) > 50) {
            $errores['numero_acto'][] = 'Escriba el número del acto (hasta 50 caracteres).';
        }
        $concepto = $texto('concepto');
        if (! self::largoValido($concepto, self::LARGO_CONCEPTO)) {
            $errores['concepto'][] = 'Escriba el concepto (de 10 a 1.000 caracteres).';
        }
        foreach (['ordenador' => 'el ordenador del gasto', 'ordenador_cargo' => 'el cargo del ordenador', 'responsable' => 'quien firma con el ordenador', 'responsable_cargo' => 'el cargo de quien firma'] as $campo => $nombre) {
            if ($texto($campo) === '' || mb_strlen($texto($campo)) > self::LARGO_NOMBRE) {
                $errores[$campo][] = "Escriba {$nombre} (hasta 150 caracteres).";
            }
        }
        $justificaciones = self::lineas($entrada['lineas'] ?? '');
        if ($justificaciones === []) {
            $errores['lineas'][] = 'Seleccione al menos un registro.';
        }
        if ($tipo->exigeJustificacion()) {
            $sinJustificar = count(array_filter($justificaciones, static fn (string $valor): bool => ! self::largoValido($valor, self::LARGO_TEXTO)));
            if ($sinJustificar > 0) {
                $errores['lineas'][] = $sinJustificar === 1
                    ? 'Una reserva no tiene justificación (de 10 a 500 caracteres).'
                    : "{$sinJustificar} reservas no tienen justificación (de 10 a 500 caracteres).";
            }
        } else {
            $justificaciones = array_map(static fn (string $valor): string => mb_substr($valor, 0, self::LARGO_TEXTO), $justificaciones);
        }
        if ($errores !== [] || $tipoActo === null) {
            throw new InvalidConstitucion(implode(' ', array_merge(...array_values($errores))), $errores);
        }

        return new self(
            $tipo,
            $plazo,
            $fecha,
            $tipoActo,
            $numero,
            $concepto,
            $extemporanea ? $motivo : '',
            $texto('ordenador'),
            $texto('ordenador_cargo'),
            $texto('responsable'),
            $texto('responsable_cargo'),
            $justificaciones,
            round((float) $texto('total'), 2),
        );
    }

    /**
     * El motivo de una anulación, sin espacios repetidos.
     *
     * @throws InvalidConstitucion
     */
    public static function motivoAnulacion(string $motivo): string
    {
        $motivo = self::limpio($motivo);
        if (! self::largoValido($motivo, self::LARGO_TEXTO)) {
            throw new InvalidConstitucion('Escriba el motivo de la anulación (de 10 a 500 caracteres).', ['motivo' => ['Escriba el motivo.']]);
        }

        return $motivo;
    }

    /**
     * @return array<string, string>
     */
    private static function lineas(mixed $json): array
    {
        $lineas = is_string($json) ? json_decode($json, true) : null;
        $justificaciones = [];
        foreach (is_array($lineas) ? $lineas : [] as $linea) {
            $llave = is_array($linea) && is_string($linea['llave'] ?? null) ? $linea['llave'] : '';
            if (preg_match('/^[0-9a-f]{40}$/', $llave) === 1) {
                $justificaciones[$llave] = self::limpio($linea['justificacion'] ?? '');
            }
        }

        return $justificaciones;
    }

    private static function limpio(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) preg_replace('/\s+/u', ' ', (string) $valor)) : '';
    }

    private static function largoValido(string $texto, int $maximo): bool
    {
        return mb_strlen($texto) >= self::LARGO_MINIMO && mb_strlen($texto) <= $maximo;
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
