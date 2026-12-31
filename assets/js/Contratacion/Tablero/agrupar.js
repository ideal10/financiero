/** Las cuentas del Tablero: funciones sobre las filas de los contratos, sin nada de la pantalla. */

const redondo = (valor) => Math.round(valor * 100) / 100;

/** Las dimensiones por las que se puede filtrar al hacer clic: qué valor tiene un contrato en cada una. */
export const DIMENSIONES = {
    situacion: (contrato) => [contrato.situacion],
    tipo: (contrato) => [contrato.tipo || "Sin tipo"],
    modalidad: (contrato) => [contrato.modalidad || "Sin modalidad"],
    dependencia: (contrato) => [contrato.dependencia],
    supervisor: (contrato) => [contrato.supervisor || "Sin supervisor"],
    contratista: (contrato) => [contrato.contratista || "Sin contratista"],
    mes: (contrato) => [contrato.fecha.slice(0, 7)],
    vence: (contrato) => [contrato.terminacion.slice(0, 7)],
    alerta: (contrato) => (contrato.alertas.length ? contrato.alertas : []),
    sector: (contrato) => [...new Set(contrato.aportes.length ? contrato.aportes.map(({ sector }) => sector) : [FUNCIONAMIENTO])],
};

export const FUNCIONAMIENTO = "Sin proyecto (funcionamiento)";

/**
 * Los contratos que admiten los filtros. `salvo` es la dimensión de la gráfica
 * que pregunta: no se filtra a sí misma, para que sus otras barras no desaparezcan.
 */
export const filtrar = (contratos, filtros, salvo = "") => contratos.filter((contrato) => Object.entries(filtros).every(([dimension, clave]) => !clave || dimension === salvo || DIMENSIONES[dimension](contrato).includes(clave)));

/** Cuántos hay de cada uno, y su valor. */
function agrupar(contratos, dimension, medir) {
    const grupos = new Map();
    contratos.forEach((contrato) => DIMENSIONES[dimension](contrato).forEach((clave) => {
        const grupo = grupos.get(clave) ?? { clave, cuantos: 0, total: 0 };
        grupo.cuantos++;
        grupo.total = redondo(grupo.total + medir(contrato, clave));
        grupos.set(clave, grupo);
    }));
    return [...grupos.values()];
}

/** Barras por valor, de mayor a menor. Un contrato con dos sectores pone en cada uno lo que compromete en él. */
export function porValor(contratos, dimension) {
    const medir = dimension !== "sector" ? (contrato) => contrato.total : (contrato, sector) => (contrato.aportes.length ? contrato.aportes.filter((aporte) => aporte.sector === sector).reduce((suma, { valor }) => suma + valor, 0) : contrato.compromiso);
    return agrupar(contratos, dimension, medir).map(({ clave, cuantos, total }) => ({ clave, nombre: clave, valor: total, nota: contar(cuantos) })).sort((uno, otro) => otro.valor - uno.valor);
}

export const contar = (cuantos) => `${cuantos} ${cuantos === 1 ? "contrato" : "contratos"}`;

/** Barras por cantidad, en el orden de `claves` o de mayor a menor. */
export function porCantidad(contratos, dimension, nombres = null) {
    const grupos = agrupar(contratos, dimension, () => 0).map(({ clave, cuantos }) => ({ clave, nombre: nombres?.[clave] ?? clave, valor: cuantos }));
    if (!nombres) {
        return grupos.sort((uno, otro) => otro.valor - uno.valor);
    }
    const orden = Object.keys(nombres);
    return grupos.sort((uno, otro) => orden.indexOf(uno.clave) - orden.indexOf(otro.clave));
}

const MESES = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

/** Todos los meses entre el primero y el último, también los vacíos: un hueco también dice algo. */
export function porMes(contratos, dimension, medir) {
    const grupos = new Map(agrupar(contratos.filter((contrato) => /^\d{4}-\d{2}$/.test(DIMENSIONES[dimension](contrato)[0])), dimension, medir).map((grupo) => [grupo.clave, grupo]));
    const claves = [...grupos.keys()].sort();
    const meses = [];
    for (let clave = claves[0]; clave && clave <= claves.at(-1); clave = siguiente(clave)) {
        const { total = 0, cuantos = 0 } = grupos.get(clave) ?? {};
        meses.push({ clave, nombre: `${MESES[Number(clave.slice(5)) - 1]} ${clave.slice(2, 4)}`, valor: total, nota: contar(cuantos) });
    }
    return meses;
}

function siguiente(mes) {
    const [anio, numero] = mes.split("-").map(Number);
    return numero === 12 ? `${anio + 1}-01` : `${anio}-${String(numero + 1).padStart(2, "0")}`;
}

export function cifras(contratos) {
    const suma = (campo) => redondo(contratos.reduce((total, contrato) => total + contrato[campo], 0));
    return { cuantos: contratos.length, total: suma("total"), compromiso: suma("compromiso"), obligacion: suma("obligacion"), pago: suma("pago") };
}
