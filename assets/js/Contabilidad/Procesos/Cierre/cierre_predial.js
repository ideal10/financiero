/** Contabilidad > Procesos > Cierre predial y bomberil (docs/es/contabilidad/cierre-predial.md). */
import { CENTRO_COSTO, montarCierre } from "./cierre.js";

const TITULO = "Resultados cierre";

/** Each issuing account over its balances, with the property tax totals under the urban and the rural ones and the fire levy totals at the end. */
function leerSecciones({ sections, property_tax_totals: predial, fire_levy_totals: bomberil }) {
    const filasDe = ({ account, account_name, balances }) => [{ isTitulo: true, account, account_name }, ...balances];
    const total = (nombre, valores) => ({ isTitulo: true, third_party_name: nombre, ...valores });
    const [urbano, rural, bomberos] = sections;
    return {
        filas: [...filasDe(urbano), ...filasDe(rural), total("Totales predial", predial), ...filasDe(bomberos), total("Totales bomberil", bomberil)],
        cantidad: sections.reduce((suma, { balances }) => suma + balances.length, 0),
        resumen: [{ label: "Saldo predial", value: predial.balance, format: "money" }, { label: "Saldo bomberil", value: bomberil.balance, format: "money" }],
    };
}

montarCierre({
    titulo: "Cierre Predial y Bomberil",
    ruta: "Contabilidad/Procesos/CierrePredial",
    nota: "Genere los saldos de las cuentas emisoras del predial y la sobretasa bomberil, y contabilice su traslado a las receptoras.",
    filtro: CENTRO_COSTO,
    leer: leerSecciones,
    pasoGuardar: "contabilizar",
    pasos: [
        { clave: "generar", label: "Generar", ruta: "getTraslado", titulo: TITULO, reinicia: true },
        {
            clave: "contabilizar", label: "Contabilizar", ruta: "guardarTraslado", titulo: TITULO, puede: (hechos) => hechos.includes("generar"),
            confirma: ({ vigencia, filtro }) => ({ title: "¿Contabilizar el traslado?", message: `Se guardará el comprobante de traslado de saldos predial y bomberil de la vigencia ${vigencia}, centro de costo ${filtro}.` }),
        },
    ],
});
