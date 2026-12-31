/**
 * Las columnas de las tablas de análisis del tablero (las pinta
 * ficha_tabla.js). Las filas vienen de
 * modules/Presupuesto/Tablero/TablasTablero.php.
 */
import { pesos as escribirPesos, porcentaje } from "./configuraciones.js";

const suma = (filas, campo) => filas.reduce((total, fila) => total + fila[campo], 0);
const texto = (nombre, campo, mas = {}) => ({ nombre, tipo: "texto", valor: (fila) => fila[campo], ...mas });
const pesos = (nombre, campo, mas = {}) => ({ nombre, tipo: "pesos", valor: (fila) => fila[campo], total: (filas) => suma(filas, campo), ...mas });
/** Una resta de dos campos, en pesos. */
const resta = (nombre, uno, otro, mas = {}) => ({ nombre, tipo: "pesos", valor: (fila) => fila[uno] - fila[otro], total: (filas) => suma(filas, uno) - suma(filas, otro), ...mas });
/** Qué parte es `campo` de `base`; sin base no hay porcentaje. */
const parte = (nombre, campo, base, mas = {}) => {
    const calcular = (valor, total) => (total > 0 ? porcentaje(valor, total) : null);
    return { nombre, tipo: "porcentaje", valor: (fila) => calcular(fila[campo], fila[base]), total: (filas) => calcular(suma(filas, campo), suma(filas, base)), ...mas };
};
const EJECUCION = [pesos("Definitivo", "definitivo"), pesos("Disponibilidades", "disponibilidades"), pesos("Compromisos", "compromisos"), pesos("Obligado", "obligado"), pesos("Pagado", "pagos")];

export const meses = () => [
    // Por nombre quedarían en orden alfabético.
    { ...texto("Mes", "mes"), tipo: "texto", orden: (fila) => fila.orden },
    pesos("Recaudo", "recaudo"),
    pesos("Disponibilidades", "disponibilidades"),
    pesos("Compromisos", "compromisos"),
    pesos("Obligado", "obligado"),
    pesos("Pagado", "pagos"),
    resta("Recaudo menos pagado", "recaudo", "pagos"),
];

export const ingresos = (anio) => {
    const variacion = (actual, anterior) => (anterior > 0 ? porcentaje(actual - anterior, anterior) : null);
    return [
        texto("Cuenta", "codigo"),
        texto("Concepto", "nombre"),
        pesos("Presupuesto", "presupuesto"),
        pesos("Recaudo", "recaudo"),
        parte("% recaudado", "recaudo", "presupuesto"),
        resta("Por recaudar", "presupuesto", "recaudo", { ayuda: "En rojo, lo que se recaudó de más" }),
        pesos("Recaudo " + (anio - 1), "anterior"),
        resta("Diferencia", "recaudo", "anterior"),
        { nombre: "Variación", tipo: "porcentaje", valor: (fila) => variacion(fila.recaudo, fila.anterior), total: (filas) => variacion(suma(filas, "recaudo"), suma(filas, "anterior")) },
    ];
};

export const gastos = () => [texto("Cuenta", "codigo"), texto("Concepto", "nombre"), ...EJECUCION, resta("Disponible", "definitivo", "disponibilidades"), parte("% obligado", "obligado", "definitivo")];

export const vigencias = () => [texto("Código", "codigo"), texto("Vigencia del gasto", "nombre"), ...EJECUCION, parte("% comprometido", "compromisos", "definitivo"), parte("% obligado", "obligado", "definitivo")];

export const rubros = () => [
    texto("Rubro", "codigo", { detalle: (fila) => fila.bpin && "BPIN " + fila.bpin }),
    texto("Nombre", "nombre"),
    texto("Dependencia", "dependencia"),
    texto("Fuente", "fuente"),
    texto("Vigencia", "vigencia_gasto"),
    texto("Medio de pago", "medio_pago"),
    pesos("Definitivo", "definitivo"),
    pesos("Disponibilidades", "disponibilidades"),
    pesos("Saldo", "saldo"),
    parte("% usado", "disponibilidades", "definitivo"),
];

export const cierre = () => [
    texto("Fuente", "codigo"),
    texto("Nombre", "nombre"),
    pesos("Recaudo", "recaudo"),
    pesos("Pagado", "pagos"),
    pesos("Queda", "saldo", { ayuda: "Recaudo menos pagado" }),
    pesos("Cuentas por pagar", "por_pagar", { ayuda: "Obligado sin pagar" }),
    pesos("Reservas", "reservas", { ayuda: "Comprometido sin obligar" }),
    pesos("Sobra o falta", "resultado", { ayuda: "Lo que queda, menos cuentas por pagar y reservas" }),
];

/** @param total lo comprometido con todos los terceros: el porcentaje no cambia al buscar. */
export const terceros = (total) => {
    const peso = (valor) => (total > 0 ? porcentaje(valor, total) : null);
    return [
        texto("Documento", "documento"),
        texto("Tercero", "nombre"),
        { nombre: "RP", tipo: "numero", valor: (fila) => fila.cantidad, total: (filas) => suma(filas, "cantidad") },
        pesos("Compromisos", "compromisos"),
        { nombre: "% del total", tipo: "porcentaje", valor: (fila) => peso(fila.compromisos), total: (filas) => peso(suma(filas, "compromisos")) },
        pesos("Obligado", "obligado"),
        pesos("Pagado", "pagos"),
        resta("Por obligar", "compromisos", "obligado"),
    ];
};

const nombreObligacion = ({ numero, nomina }) => (nomina ? "Nómina " : "") + numero;

/**
 * @param enlace la dirección del RP, o vacío si es de otra base
 * @param enlaceObligacion la de una obligación de esa fila, o vacío si no se puede abrir
 */
export const porPagar = (enlace, enlaceObligacion) => [
    texto("RP", "numero", { enlace, detalle: (fila) => fila.entidad }),
    texto("Obligaciones", "obligaciones", {
        ayuda: "Las que no se han pagado del todo, con lo que falta de cada una",
        valor: (fila) => fila.obligaciones.map(nombreObligacion).join(", "),
        lista: (fila) => fila.obligaciones.map((obligacion) => ({
            texto: nombreObligacion(obligacion),
            enlace: enlaceObligacion(fila, obligacion),
            // Si es una sola, falta lo mismo que dice la columna Por pagar.
            detalle: fila.obligaciones.length > 1 && obligacion.saldo !== null ? escribirPesos(obligacion.saldo) : "",
        })),
    }),
    texto("Fecha del RP", "fecha", { orden: (fila) => fila.fecha.split("/").reverse().join("") }),
    texto("Tercero", "tercero"),
    texto("Objeto", "objeto", { corta: true }),
    pesos("Obligado", "valor"),
    pesos("Pagado", "ejecutado"),
    pesos("Por pagar", "saldo"),
];
