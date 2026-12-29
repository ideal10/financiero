<?php
/**
 * Las normas que muestra el botón Norma de las pantallas de nómina
 * (Parametrización > Nómina > Normas de nómina). Entran las que estaban en el
 * código, leídas en su página oficial. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const FUNCION_PUBLICA = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    private const MINTIC = 'https://normograma.mintic.gov.co/mintic/compilacion/docs/';

    /** concepto, vigencia (null si rige siempre), norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['uvt', 2026, 'Resolución DIAN 238 de 2025', 'Artículo 1', 'https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0238_2025.htm', 'Fija la UVT de 2026 en $52.374.'],
        ['salario', 2026, 'Decreto 1469 de 2025', 'Artículo 1', self::MINTIC.'decreto_1469_2025.htm', 'Fija el salario mínimo de 2026 en $1.750.905.'],
        ['salario', 2026, 'Decreto 159 de 2026', 'Artículos 1 y 2', self::MINTIC.'decreto_0159_2026.htm', 'Lo fija de forma transitoria en el mismo valor, mientras el Consejo de Estado decide la demanda contra el decreto anterior.'],
        ['transporte', null, 'Ley 15 de 1959', 'Artículo 2', self::FUNCION_PUBLICA.'172765', 'Crea el auxilio de transporte.'],
        ['transporte', 2026, 'Decreto 1470 de 2025', 'Artículo 1', self::MINTIC.'decreto_1470_2025.htm', 'Fija el auxilio de transporte de 2026 en $249.095.'],
        ['base_transporte', 2026, 'Decreto 1470 de 2025', 'Artículo 1', self::MINTIC.'decreto_1470_2025.htm', 'Lo reconoce a quienes devengan hasta dos veces el salario mínimo mensual vigente.'],
        ['alimentacion', 2026, 'Decreto 323 de 2026', 'Artículo 10', self::FUNCION_PUBLICA.'273817', 'Para los empleados públicos de las entidades territoriales, lo fija en $105.857 mensuales.'],
        ['base_alimentacion', 2026, 'Decreto 323 de 2026', 'Artículo 10', self::FUNCION_PUBLICA.'273817', 'Lo reconoce a los empleados públicos con asignación básica de hasta $2.968.261.'],
        ['base_fondo', null, 'Ley 797 de 2003', 'Artículos 7 y 8', 'http://www.secretariasenado.gov.co/senado/basedoc/ley_0797_2003.html', 'Desde cuatro salarios mínimos el aporte es del 1 %. Desde dieciséis se suma otro, que crece con el ingreso.'],
        ['arl', null, 'Decreto 1772 de 1994', 'Artículos 11 y 13', self::FUNCION_PUBLICA.'8803', 'Dice sobre qué salario se cotiza en el sector público y trae la tabla de porcentajes por clase de riesgo.'],
        ['parafiscales', null, 'Ley 21 de 1982', 'Artículos 7, 8 y 11', self::FUNCION_PUBLICA.'4827', 'Obliga a los municipios y departamentos a aportar al subsidio familiar, el SENA, la ESAP y los institutos técnicos, y dice cuánto va a cada uno.'],
        ['parafiscales', null, 'Ley 89 de 1988', 'Artículo 1', 'https://normograma.sena.edu.co/compilacion/docs/ley_0089_1988.htm', 'Fija el aporte al ICBF en el 3 % de la nómina mensual de salarios.'],
    ];

    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS hum_normas (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                concepto VARCHAR(30) NOT NULL COMMENT 'Modules\\\\GestionHumana\\\\Norma\\\\ConceptoNorma',
                vigencia SMALLINT UNSIGNED NULL COMMENT 'Vacía si rige siempre',
                norma VARCHAR(150) NOT NULL,
                articulo VARCHAR(100) NOT NULL,
                enlace VARCHAR(300) NOT NULL,
                dice VARCHAR(500) NOT NULL,
                estado CHAR(1) NOT NULL DEFAULT 'S',
                KEY idx_hum_normas_concepto (concepto, estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            []
        );
        $cargadas = $this->con->select('SELECT COUNT(*) AS total FROM hum_normas', []);
        if ((int) $cargadas['total'] > 0) {
            return;
        }
        foreach (self::NORMAS as $norma) {
            $this->con->update('INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice) VALUES (?, ?, ?, ?, ?, ?)', $norma);
        }
    }

    /** No se borra: la entidad agrega las suyas. */
    public function down(){}
};
