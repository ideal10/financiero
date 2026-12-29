<?php
/**
 * Las normas del salario de cada nivel, las horas mensuales y el periodo de pago,
 * leídas en su página oficial, para el botón Norma de esas pantallas. No agrega las
 * que ya estén, así que volver a correrla no cambia nada. Cuando ideal-10.com
 * entregue las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const FUNCION_PUBLICA = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** concepto, vigencia (null si rige siempre), norma, artículo, id de la página, qué dice */
    private const NORMAS = [
        ['nivel_salarial', null, 'Concepto 219941 de 2022, Función Pública', 'Cita la Constitución, artículos 313 y 315', '193063', 'El concejo fija las escalas de remuneración y el alcalde el salario de cada empleo, dentro de los límites máximos del Gobierno nacional.'],
        ['nivel_salarial', 2026, 'Decreto 323 de 2026', 'Artículo 7', '273817', 'Límites de 2026 para la asignación básica mensual: directivo $23.137.521, asesor $18.494.549, profesional $12.919.932, técnico $4.789.503 y asistencial $4.741.982.'],
        ['horas_mensuales', null, 'Concepto 208171 de 2024, Función Pública', 'Cita el Decreto 1042 de 1978, artículo 33', '266356', 'Con la jornada de 44 horas semanales, el mes tiene 190 horas (44 por 4,33 semanas). El valor de la hora es el salario dividido entre 190, no entre 240.'],
        ['periodo_pago', null, 'Concepto 122491 de 2024, Función Pública', 'Respuesta a la consulta', '249196', 'Cada entidad decide la forma y la fecha de pago. La nómina se liquida sobre meses de 30 días, aunque tengan 28, 29 o 31.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $vigencia, $norma, $articulo, $pagina, $dice]) {
            $this->con->update(
                'INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, ?, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ? AND articulo = ?)',
                [$concepto, $vigencia, $norma, $articulo, self::FUNCION_PUBLICA.$pagina, $dice, $concepto, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
