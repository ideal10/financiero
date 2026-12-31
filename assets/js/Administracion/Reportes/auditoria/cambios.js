/**
 * <cambios-auditoria>: el antes y el después de una operación del historial,
 * los datos generales y los detalles. Lo que no cambió va plegado.
 */
import { columnasDe, cuantos, esLargo, valor } from "./comun.js";

/** Cómo quedó cada detalle en el antes y después. */
const ESTADOS = {
    modificado: { nombre: "Modificado", tono: "warning" },
    eliminado: { nombre: "Eliminado", tono: "danger" },
    agregado: { nombre: "Agregado", tono: "info" },
};

const COLUMNAS_CAMPOS = [
    { key: "campo", label: "Campo", width: "20%" },
    { key: "antes", label: "ANTES", width: "40%" },
    { key: "despues", label: "DESPUÉS", width: "40%" },
];
const COLUMNAS_LINEAS = [
    { key: "estado", label: "Estado", align: "center", fit: true },
    { key: "antes", label: "ANTES", width: "50%" },
    { key: "despues", label: "DESPUÉS", width: "50%" },
];

/**
 * La comparación (ComparacionCambios.php) como se lee: los cambios, y aparte
 * lo que quedó igual. Un "antes" va siempre seguido de su "despues".
 */
export function leerCambios({ campos, columnas, lineas, hay_cambios }) {
    const lado = (celdas, cambian, tono) => celdas && celdas.map((celda, i) => ({
        label: columnas[i] ?? "",
        value: valor(columnas[i] ?? "", celda) || (cambian.includes(i) ? "(vacío)" : ""),
        tone: cambian.includes(i) ? tono : "",
    }));
    const fila = (estado, antes, despues, cambian = []) => ({ estado: ESTADOS[estado], antes: lado(antes, cambian, "danger"), despues: lado(despues, cambian, "info") });
    const cambios = lineas.flatMap((linea, i) => {
        switch (linea.tipo) {
            case "antes":
                return [fila("modificado", linea.celdas, lineas[i + 1].celdas, linea.cambian)];
            case "eliminada":
                return [fila("eliminado", linea.celdas, null)];
            case "agregada":
                return [fila("agregado", null, linea.celdas)];
            default:
                return [];
        }
    });
    const resumen = Object.values(ESTADOS)
        .map((estado) => [cambios.filter((cambio) => cambio.estado === estado).length, estado.nombre.toLowerCase()])
        .filter(([cantidad]) => cantidad)
        .map(([cantidad, nombre]) => cuantos(cantidad, nombre, nombre + "s"));
    const modificados = campos.filter((campo) => campo.cambio).length;
    const distinto = (campo) => campo.cambio || campo.antes !== campo.despues;
    return {
        hayCambios: hay_cambios,
        total: modificados + cambios.length,
        columnas,
        campos: campos.filter(distinto),
        camposIguales: campos.filter((campo) => !distinto(campo)),
        lineas: cambios,
        lineasIguales: lineas.filter((linea) => linea.tipo === "igual").map((linea) => linea.celdas),
        resumenCampos: modificados ? cuantos(modificados, "dato modificado", "datos modificados") : "Sin cambios",
        resumenLineas: resumen.join(" · ") || "Sin cambios",
    };
}

/** Los datos sin cambios por filas: de a dos los cortos y, después, uno por fila los largos. */
function filasDatos(campos) {
    const datos = campos.map(({ campo, despues }) => ({ campo, texto: valor(campo, despues) }));
    const cortos = datos.filter(({ texto }) => !esLargo(texto));
    const filas = [];
    for (let i = 0; i < cortos.length; i += 2) {
        filas.push(cortos.slice(i, i + 2));
    }
    return [...filas, ...datos.filter(({ texto }) => esLargo(texto)).map((dato) => [dato])];
}

export const CambiosAuditoria = {
    props: { /** Lo que devuelve leerCambios(). */ cambios: { type: Object, required: true } },
    data: () => ({ COLUMNAS_CAMPOS, COLUMNAS_LINEAS }),
    computed: {
        columnasIguales() {
            return columnasDe(this.cambios.columnas, this.cambios.lineasIguales);
        },
        datosIguales() {
            return filasDatos(this.cambios.camposIguales);
        },
    },
    methods: {
        cuantos,
        valor,
        /** Un detalle que solo está en un lado lleva el color en toda la fila. */
        tonoDe: ({ estado, antes, despues }) => (antes && despues ? "" : estado.tono),
    },
    template: `
        <ui-empty v-if="!cambios.hayCambios" title="Sin diferencias" text="Los datos que guarda Auditoría son iguales antes y después de esta operación." />

        <ui-panel title="Información general">
            <template #actions><ui-badge tone="primary" pill :label="cambios.resumenCampos" /></template>
            <ui-table v-if="cambios.campos.length" :columns="COLUMNAS_CAMPOS" :rows="cambios.campos" row-key="campo" caption="Datos generales, antes y después">
                <template #cell-campo="{ value }"><strong>{{ value }}</strong></template>
                <template #cell-antes="{ row }"><div :class="row.cambio ? 'ui-alert ui-tone-danger' : null">{{ valor(row.campo, row.antes) }}</div></template>
                <template #cell-despues="{ row }"><div :class="row.cambio ? 'ui-alert ui-tone-info' : null">{{ valor(row.campo, row.despues) }}</div></template>
            </ui-table>
            <details v-if="cambios.camposIguales.length">
                <summary class="ui-link">{{ cuantos(cambios.camposIguales.length, 'dato sin cambios', 'datos sin cambios') }}</summary>
                <!-- Sin encabezado, dos datos por fila y cada texto largo en la suya: <ui-table> no une columnas. -->
                <div class="ui-table-wrap">
                    <table class="ui-table ui-table--striped">
                        <tbody class="ui-table__body">
                            <tr v-for="(fila, i) in datosIguales" :key="i" class="ui-table__row">
                                <template v-for="dato in fila" :key="dato.campo">
                                    <td class="ui-table__td">{{ dato.campo }}</td>
                                    <td class="ui-table__td" :colspan="fila.length === 1 ? 3 : 1">{{ dato.texto || '—' }}</td>
                                </template>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </ui-panel>

        <ui-panel v-if="cambios.lineas.length || cambios.lineasIguales.length" title="Detalles">
            <template #actions><ui-badge tone="primary" pill :label="cambios.resumenLineas" /></template>
            <ui-table v-if="cambios.lineas.length" :columns="COLUMNAS_LINEAS" :rows="cambios.lineas" :row-tone="tonoDe" :striped="false" caption="Detalles, antes y después">
                <template #cell-estado="{ value }"><ui-badge :tone="value.tono" :label="value.nombre" /></template>
                <template #cell-antes="{ value }"><ui-details v-if="value" :items="value" /><span v-else class="ui-secondary">No existía</span></template>
                <template #cell-despues="{ value }"><ui-details v-if="value" :items="value" /><span v-else class="ui-secondary">No existe</span></template>
            </ui-table>
            <details v-if="cambios.lineasIguales.length">
                <summary class="ui-link">{{ cuantos(cambios.lineasIguales.length, 'detalle sin cambios', 'detalles sin cambios') }}</summary>
                <ui-table :columns="columnasIguales" :rows="cambios.lineasIguales" caption="Detalles sin cambios" />
            </details>
        </ui-panel>`,
};
