/** Kardex > Tipos de documento (docs/es/almacen/kardex.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { CatalogoKardex } from "./catalogo.js";

const COSTOS = { digitado: "Se digita", calculado: "Lo calcula el sistema", origen: "El del documento que devuelve" };
const NATURALEZAS = [{ value: "entrada", label: "Entrada" }, { value: "salida", label: "Salida" }, { value: "traslado", label: "Traslado" }];

mountScreen({
    components: { CatalogoKardex },
    data: () => ({
        NATURALEZAS,
        COLUMNAS: [
            { key: "codigo", label: "Código", align: "center", fit: true }, { key: "nombre", label: "Nombre" }, { key: "naturaleza", label: "Qué hace", fit: true, format: (valor) => NATURALEZAS.find(({ value }) => value === valor).label },
            { key: "costo", label: "Costo", nowrap: true, format: (costo) => COSTOS[costo] },
            { key: "pide_tercero", label: "Exige tercero", align: "center", fit: true, format: (pide) => (pide ? "Sí" : "No") }, { key: "pide_soporte", label: "Exige soporte", align: "center", fit: true, format: (pide) => (pide ? "Sí" : "No") },
        ],
        nuevo: () => ({ codigo: "", nombre: "", naturaleza: "entrada", devolucion: false, pide_tercero: false, pide_soporte: false }),
        leer: (fila) => ({ ...fila, devolucion: fila.costo === "origen" }),
    }),
    template: `
        <catalogo-kardex titulo="Tipos de documento del kardex" icono="document" uno="el tipo" muchos="tipos de documento" nota="Cada tipo tiene su numeración. Lo que hace no cambia después del primer documento." :columnas="COLUMNAS" :nuevo="nuevo" :leer="leer">
            <template #default="{ datos, isSoloLectura }">
                <ui-input v-model="datos.codigo" label="Código" required maxlength="5" autocomplete="off" :disabled="isSoloLectura" />
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="60" autocomplete="off" :disabled="isSoloLectura" />
                <ui-segmented v-model="datos.naturaleza" class="ui-span-full" label="Qué hace" required :options="NATURALEZAS" :disabled="isSoloLectura" />
                <ui-switch v-if="datos.naturaleza !== 'traslado'" v-model="datos.devolucion" class="ui-span-full" label="Es una devolución: cita otro documento y toma su costo" :disabled="isSoloLectura" />
                <ui-switch v-model="datos.pide_tercero" label="Exige tercero" :disabled="isSoloLectura" />
                <ui-switch v-model="datos.pide_soporte" label="Exige número y fecha de soporte" :disabled="isSoloLectura" />
            </template>
        </catalogo-kardex>`,
});
