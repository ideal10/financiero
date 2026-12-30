<?php
/**
 * Las normas de la retención en la fuente sobre pagos laborales, leídas en su
 * página oficial, para los botones Norma de su cálculo. No agrega las que ya
 * están, así que volver a correrla no cambia nada. Cuando ideal-10.com entregue
 * las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const ESTATUTO = 'http://www.secretariasenado.gov.co/senado/basedoc/estatuto_tributario_';
    private const DECRETO = 'https://normograma.dian.gov.co/dian/compilacion/docs/decreto_1625_2016.htm';

    /** concepto, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['retencion_pagos', 'Estatuto Tributario', 'Artículo 206', self::ESTATUTO.'pr008.html#206', 'Todo lo que se recibe por una relación laboral paga impuesto, salvo lo que enumera el artículo. Las pensiones pagan solo sobre lo que pase de 1.000 UVT en el mes.'],
        ['retencion_pagos', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.6, numerales 1 a 3', self::DECRETO.'#1.2.4.1.6', 'De los pagos se restan los aportes obligatorios a salud y a pensión.'],
        ['retencion_pagos', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.11', self::DECRETO.'#1.2.4.1.11', 'A las cesantías y a sus intereses no se les hace retención.'],
        ['retencion_pagos', 'Decreto 1625 de 2016', 'Artículo 1.2.1.11.2', self::DECRETO.'#1.2.1.11.2', 'Los viáticos de alimentación y alojamiento de los empleados oficiales en comisión no son ingreso gravable.'],
        ['retencion_pagos', 'Oficio DIAN 23438 de 2015', 'Respuesta a la consulta', 'https://normograma.dian.gov.co/dian/compilacion/docs/oficio_dian_23438_2015.htm', 'La incapacidad por una enfermedad que no es laboral sí paga impuesto de renta.'],
        ['retencion_procedimiento', 'Estatuto Tributario', 'Artículo 385', self::ESTATUTO.'pr015.html#385', 'Procedimiento 1: la tabla se aplica a todo lo pagado en el mes, sin cesantías. La prima de Navidad del sector público se busca aparte en la tabla.'],
        ['retencion_procedimiento', 'Estatuto Tributario', 'Artículo 386', self::ESTATUTO.'pr015.html#386', 'Procedimiento 2: en junio y en diciembre se suma lo pagado en los doce meses anteriores y se divide por 13. Con menos de doce meses, se divide por los que lleve.'],
        ['retencion_procedimiento', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.4', self::DECRETO.'#1.2.4.1.4', 'El porcentaje fijo es el impuesto de la tabla dividido por el ingreso mensual promedio. Rige los seis meses siguientes.'],
        ['retencion_deducciones', 'Estatuto Tributario', 'Artículo 387', self::ESTATUTO.'pr015.html#387', 'Por dependientes, hasta el 10 % de lo recibido en el mes y 32 UVT. Por medicina prepagada o seguro de salud, hasta 16 UVT al mes. Dice quiénes son dependientes.'],
        ['retencion_deducciones', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.23', self::DECRETO.'#1.2.4.1.23', 'Por intereses del crédito de vivienda, hasta 100 UVT al mes.'],
        ['retencion_exenta', 'Estatuto Tributario', 'Artículo 206, numeral 10', self::ESTATUTO.'pr008.html#206', 'El 25 % de los pagos laborales, después de restar los aportes, las deducciones y las demás rentas exentas. Hasta 790 UVT en el año.'],
        ['retencion_tope', 'Estatuto Tributario', 'Artículo 388', self::ESTATUTO.'pr015.html#388', 'Las deducciones y las rentas exentas no pasan del 40 % de lo que queda después de restar los aportes.'],
        ['retencion_tope', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.6, parágrafo 3', self::DECRETO.'#1.2.4.1.6', 'Tampoco pueden pasar de 1.340 UVT en el año.'],
        ['retencion_tarifa', 'Estatuto Tributario', 'Artículo 383', self::ESTATUTO.'pr015.html#383', 'La tabla empieza en 95 UVT y va del 19 % al 39 %, por tramos.'],
        ['retencion_tarifa', 'Decreto 1625 de 2016', 'Artículo 1.2.4.1.17', self::DECRETO.'#1.2.4.1.17', 'La tabla completa, con la forma de calcular cada tramo.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ? AND articulo = ?)",
                [$concepto, $norma, $articulo, $enlace, $dice, $concepto, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
