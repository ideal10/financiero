<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarIngresosQuery;

/**
 * Qué documento de tesorería va con cada recaudo del presupuesto. Las tablas del
 * presupuesto, cómo se unen y qué documentos cuentan son los de
 * AuxiliarIngresosQuery::RECAUDOS, para que la revisión y la ejecución de
 * ingresos sumen lo mismo; aquí solo va lo que se recaudó.
 */
final class OrigenRecaudo
{
    /** Lo que entró y no se ha identificado: no tiene tabla en el presupuesto. */
    public const string POR_CLASIFICAR = 'tesosinidentificar';

    private const string SUMA_NOTAS = "(SELECT COALESCE(SUM(N.valor), 0) FROM tesonotasbancarias_det AS N JOIN tesogastosbancarios AS G ON G.codigo = N.gastoban WHERE N.id_notabancab = C.id_comp AND G.tipo = 'I')";

    /**
     * Por la tabla de su cabecera (`C`): el nombre, el valor recaudado, los
     * conceptos sin rubro que se le descuentan (ver ConceptosSinRubro) y, si no
     * todos son recaudos, la condición.
     *
     * - `tesoegresos`: las retenciones se recaudan al pagar. Las de los años en
     *   que pasaban al presupuesto con la obligación se miran en ella.
     * - `tesoordenpago`: solo las obligaciones cuyas retenciones pasaron así.
     * - `tesonotasbancarias_cab`: solo lo que es ingreso; los gastos bancarios no.
     *
     * @var array<string, array{nombre: string, valor: string, conceptos?: string, condicion?: string}>
     */
    public const array CABECERAS = [
        'tesoreciboscaja' => ['nombre' => 'Recibo de caja', 'valor' => 'C.valor', 'conceptos' => ConceptosSinRubro::RECIBO],
        'tesosinreciboscaja' => ['nombre' => 'Ingresos internos', 'valor' => 'C.valor', 'conceptos' => ConceptosSinRubro::INTERNOS],
        'tesorecaudotransferencia' => ['nombre' => 'Recaudo por transferencia', 'valor' => 'C.valortotal', 'conceptos' => ConceptosSinRubro::TRANSFERENCIA],
        'teso_ingreso_bienes_servicios' => ['nombre' => 'Bienes y servicios', 'valor' => 'C.valor'],
        'tesonotasbancarias_cab' => ['nombre' => 'Nota bancaria', 'valor' => self::SUMA_NOTAS, 'conceptos' => ConceptosSinRubro::NOTA],
        'tesoegresos' => [
            'nombre' => 'Retenciones de egresos', 'valor' => 'C.retenciones', 'conceptos' => ConceptosSinRubro::EGRESO,
            'condicion' => "(EXISTS (SELECT 1 FROM pptoretencionpago AS P WHERE P.idrecibo = C.id_egreso AND P.tipo = 'egreso') OR NOT EXISTS (SELECT 1 FROM pptoretencionpago AS P WHERE P.idrecibo = C.id_orden AND P.tipo = 'orden'))",
        ],
        'tesoordenpago' => [
            'nombre' => 'Retenciones de obligaciones', 'valor' => 'C.valorretenciones', 'conceptos' => ConceptosSinRubro::OBLIGACION,
            'condicion' => "EXISTS (SELECT 1 FROM pptoretencionpago AS P WHERE P.idrecibo = C.id_orden AND P.tipo = 'orden')",
        ],
        'tesopagotercerosvigant' => [
            'nombre' => 'Retenciones de otros egresos', 'conceptos' => ConceptosSinRubro::OTROS_EGRESOS,
            'valor' => '(SELECT COALESCE(SUM(T.valor), 0) FROM tesopagotercerosvigant_retenciones AS T WHERE T.id_egreso = C.id_pago)',
        ],
        'tesoindustriaretenciones_cab' => ['nombre' => 'Retenciones de industria y comercio', 'valor' => 'C.valor'],
        'tesosuperavit' => ['nombre' => 'Superávit', 'valor' => 'C.valor'],
        'tesoreservas' => ['nombre' => 'Reservas', 'valor' => 'C.valor'],
        'srv_recaudo_factura' => ['nombre' => 'Facturas de servicios públicos', 'valor' => 'C.valor_pago'],
        'srv_acuerdo_cab' => ['nombre' => 'Acuerdos de servicios públicos', 'valor' => 'C.valor_abonado'],
        'servreciboscaja' => ['nombre' => 'Recibos de servicios públicos', 'valor' => 'C.valor'],
        'tesosinreciboscajasp' => ['nombre' => 'Ingresos internos de servicios públicos', 'valor' => 'C.valor'],
        'trans_sin_recibos_cab' => ['nombre' => 'Tránsito sin recibo', 'valor' => 'C.valor'],
        'trans_recaudo_impuesto' => ['nombre' => 'Impuesto vehicular', 'valor' => 'C.valor_recaudo'],
    ];

    /** @return array<string, string> el nombre de cada origen, por su clave */
    public static function nombres(): array
    {
        return array_map(static fn (array $origen): string => $origen['nombre'], self::CABECERAS) + [self::POR_CLASIFICAR => 'Por clasificar'];
    }

    /**
     * Las lecturas del presupuesto de una cabecera: los egresos no
     * presupuestales tienen dos tablas.
     *
     * @return list<array<string, mixed>> filas de AuxiliarIngresosQuery::RECAUDOS
     */
    public static function lecturas(string $cabecera): array
    {
        return array_values(array_filter(AuxiliarIngresosQuery::RECAUDOS, static fn (array $recaudo): bool => $recaudo['cabecera'] === $cabecera));
    }
}
