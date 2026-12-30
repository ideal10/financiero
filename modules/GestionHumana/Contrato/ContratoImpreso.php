<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Modules\GestionHumana\Certificado\CertificadoLaboral;
use NumberFormatter;

/** El texto de un contrato de trabajo, el mismo de la pantalla anterior, armado con lo guardado. */
final readonly class ContratoImpreso
{
    /**
     * @param  string  $identificacion  "Cédula Ciudadania 123"
     * @param  string  $periodo  "mensual"
     * @param  string  $ingreso  Y-m-d
     * @param  string  $terminacion  Y-m-d, o vacía si es indefinido
     */
    public function __construct(
        public int $numero,
        public TipoContrato $tipo,
        public string $entidad,
        public string $nit,
        public string $direccionEntidad,
        public string $representante,
        public string $trabajador,
        public string $identificacion,
        public string $direccion,
        public string $cargo,
        public float $salario,
        public string $periodo,
        public string $cuenta,
        public string $banco,
        public string $ingreso,
        public string $terminacion,
        public DocumentoTrabajo $documento,
    ) {
    }

    public function titulo(): string
    {
        return mb_strtoupper("Contrato de trabajo entre {$this->entidad} y {$this->trabajador}");
    }

    public function encabezado(): string
    {
        return 'Entre las partes, por un lado '.mb_strtoupper($this->representante).', representante legal de '.mb_strtoupper($this->entidad)." con NIT {$this->nit}, domiciliado en {$this->direccionEntidad}, quien en adelante y para los efectos del presente contrato se denomina como EL EMPLEADOR, y por el otro, "
            .mb_strtoupper($this->trabajador).($this->direccion === '' ? '' : ", domiciliado en la dirección {$this->direccion}").", identificado con {$this->identificacion}, quien en adelante y para los efectos del presente contrato se denomina como EL TRABAJADOR, hemos acordado suscribir este contrato de trabajo el día "
            .CertificadoLaboral::fechaLarga($this->ingreso).', el cual se regirá por las siguientes cláusulas:';
    }

    /**
     * Los artículos, en su orden: el PDF los numera.
     *
     * @return list<array{titulo: string, texto: string, lista: list<string>}>  la lista va debajo del texto
     */
    public function articulos(): array
    {
        $articulo = static fn (string $titulo, string $texto, array $lista = []): array => ['titulo' => $titulo, 'texto' => $texto, 'lista' => $lista];
        $con = static fn (string $parte, array $obligaciones): array => ["$parte:", ...array_map(static fn (int $orden, string $texto): string => self::letra($orden).") $texto", array_keys($obligaciones), $obligaciones)];

        return [
            $articulo('Naturaleza y objeto.', "Se trata de un {$this->clase()}, en vigencia del cual el EMPLEADOR contrata al TRABAJADOR para que este de forma personal, dirija su capacidad de trabajo en aras de la prestación de servicios y desempeño de las actividades propias del cargo de {$this->cargo}, y como contraprestación el EMPLEADOR pagará una remuneración."),
            $articulo('Obligaciones de las partes.', '', [...$con('1. Del empleador', $this->documento->empleador), ...$con('2. Del trabajador', $this->documento->trabajador)]),
            $articulo('Jornada laboral.', 'Se obliga a laborar la jornada de la siguiente manera:', $this->documento->horarios()),
            $articulo('Trabajo nocturno, suplementario, dominical y/o festivo.', 'Todo trabajo suplementario o en horas extras y todo trabajo en domingo o festivo en los que legalmente debe concederse descanso, se remunera conforme a la ley, así como los correspondientes recargos nocturnos.'),
            $articulo('Remuneración.', 'El EMPLEADOR pagará al TRABAJADOR por la prestación de sus servicios un salario de '.self::enLetras($this->salario).' ($'.number_format($this->salario, 2, '.', ',').').'),
            $articulo('Forma de pago.', "La forma de pago señalada en la cláusula anterior será de manera {$this->periodo} y transferida a la cuenta bancaria {$this->cuenta} de " . rtrim($this->banco, ".") . "."),
            ...($this->duracion() === '' ? [] : [$articulo('Duración del contrato.', $this->duracion())]),
            ...array_map(static fn (array $clausula): array => $articulo('', $clausula['clausula'], $clausula['paragrafo'] === '' ? [] : ['Parágrafo. '.$clausula['paragrafo']]), $this->documento->clausulas),
        ];
    }

    private function clase(): string
    {
        return match ($this->tipo) {
            TipoContrato::Fijo => 'contrato laboral a término fijo',
            TipoContrato::ObraLabor => 'contrato por obra o labor',
            TipoContrato::Aprendizaje => 'contrato de aprendizaje',
            default => 'contrato laboral a término indefinido',
        };
    }

    private function duracion(): string
    {
        $desde = CertificadoLaboral::fechaLarga($this->ingreso);
        if ($this->tipo === TipoContrato::Indefinido) {
            return "La duración del presente contrato es indefinida. Para tales efectos, inicia a regir desde el día $desde y permanecerá vigente mientras subsistan las causas que le dieron origen, salvo que de común acuerdo las partes consientan en darlo por terminado, o se incurra en alguna de las situaciones de ley que permitan la terminación unilateral del mismo.";
        }
        if ($this->terminacion === '') {
            return '';
        }

        return 'El presente contrato será por el término de '.self::tiempo($this->ingreso, $this->terminacion).", del $desde al ".CertificadoLaboral::fechaLarga($this->terminacion)
            .($this->tipo === TipoContrato::Fijo ? ', prorrogable de forma automática por un término igual al inicialmente pactado.' : '.');
    }

    /** "1 año y 6 meses". Cuenta el último día: del 1 de enero al 31 de diciembre es un año. */
    private static function tiempo(string $desde, string $hasta): string
    {
        $tiempo = (new DateTimeImmutable($desde))->diff((new DateTimeImmutable($hasta))->modify('+1 day'));
        $partes = [];
        foreach ([[$tiempo->y, 'año', 'años'], [$tiempo->m, 'mes', 'meses'], [$tiempo->d, 'día', 'días']] as [$cuantos, $uno, $varios]) {
            if ($cuantos > 0) {
                $partes[] = "$cuantos ".($cuantos === 1 ? $uno : $varios);
            }
        }
        $ultima = array_pop($partes);

        return $partes === [] ? $ultima : implode(', ', $partes)." y $ultima";
    }

    /** "UN MILLÓN DE PESOS M/CTE" */
    private static function enLetras(float $valor): string
    {
        $letras = (string) (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format(floor($valor));
        $centavos = (int) round(($valor - floor($valor)) * 100);

        return mb_strtoupper(preg_replace('/uno$/u', 'un', $letras).(preg_match('/mill(ón|ones)$/u', $letras) === 1 ? ' de' : '').' pesos'.($centavos > 0 ? " con $centavos centavos" : '')).' M/CTE';
    }

    /** a, b, … z, aa */
    private static function letra(int $orden): string
    {
        $letra = 'a';
        for (; $orden > 0; $orden--) {
            $letra = str_increment($letra);
        }

        return $letra;
    }
}
