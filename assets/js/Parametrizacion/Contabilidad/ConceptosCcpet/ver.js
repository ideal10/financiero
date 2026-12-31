/** Programación contable > Conceptos de cada cuenta CCPET: una sola lista, que se edita en la tabla (docs/es/contabilidad/programacion-contable.md). */
import { can, matchesWords, mountScreen, useRowBlocks } from "../../../stylebook/index.js";
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { useListaEditable } from "../comun/lista_editable.js";

const { computed, reactive, ref } = Vue;

const COLUMNAS = [
    { key: "cuenta", label: "Cuenta", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "general", label: "Concepto general", width: "20rem" },
    { key: "nomina", label: "Concepto de nómina", width: "20rem" },
];

/** Los dos conceptos y de dónde sale el tipo de cada uno. */
const CONCEPTOS = [{ campo: "general", tipo: "tipoGeneral", nombre: "Concepto general" }, { campo: "nomina", tipo: "tipoNomina", nombre: "Concepto de nómina" }];

const TODAS = { texto: "", estado: "" };

/** 2.1.1 agrupa a 2.1.1.01, y no a 2.1.10. */
const isDe = (cuenta, grupo) => cuenta.startsWith(`${grupo}.`) || cuenta.startsWith(`${grupo}-`);

const tieneConcepto = ({ general, nomina }) => general !== "" || nomina !== "";

mountScreen({
    components: { CampoOpcion },
    setup() {
        const lista = useListaEditable("parametrizacion/contabilidad/programacion-contable/ccpet", { lista: "cuentas", llave: "cuenta", campos: ["general", "nomina"] });
        const { filas: cuentas, form, cambiadas } = lista;
        const filtros = reactive({ ...TODAS });
        /** Con lo que se hizo la última búsqueda: al escoger un concepto la cuenta no se va de la lista. */
        const buscado = ref({ ...TODAS, con: null });
        const detalle = computed(() => cuentas.value.filter(({ clasifica }) => clasifica));

        const filas = computed(() => {
            const { texto, estado, con } = buscado.value;
            const pedido = texto.trim();
            const cumple = ({ cuenta, nombre }) => pedido === "" || cuenta.startsWith(pedido) || matchesWords(nombre, pedido);
            if (pedido === "" && estado === "") {
                return cuentas.value;
            }
            const grupos = cuentas.value.filter((fila) => !fila.clasifica && cumple(fila)).map(({ cuenta }) => cuenta);
            const halladas = detalle.value.filter((fila) => (estado === "" || con.has(fila.cuenta) === (estado === "con")) && (cumple(fila) || grupos.some((grupo) => isDe(fila.cuenta, grupo))));
            const codigos = new Set(halladas.map(({ cuenta }) => cuenta));
            for (const { cuenta } of halladas) {
                cuenta.split(/[.-]/).forEach((_parte, indice, partes) => codigos.add(partes.slice(0, indice).join(".")));
            }
            return cuentas.value.filter(({ cuenta }) => codigos.has(cuenta));
        });
        const { visible, showMore } = useRowBlocks(() => filas.value);

        function buscar() {
            buscado.value = { ...filtros, con: new Set(detalle.value.filter(({ cuenta }) => tieneConcepto(form.valores[cuenta])).map(({ cuenta }) => cuenta)) };
        }

        return {
            ...lista, COLUMNAS, CONCEPTOS, filtros, buscar, visible, showMore, textoEscogido, isEditable: can("save"),
            estados: computed(() => {
                const con = detalle.value.filter(({ cuenta }) => form.valores[cuenta] && tieneConcepto(form.valores[cuenta])).length;
                return [{ value: "", label: "Todas", count: detalle.value.length }, { value: "con", label: "Con concepto", count: con }, { value: "sin", label: "Sin concepto", count: detalle.value.length - con }];
            }),
            resumen: computed(() => `Cuentas: ${filas.value.filter(({ clasifica }) => clasifica).length}` + (cambiadas.value.length ? ` · Sin guardar: ${cambiadas.value.length}` : "")),
            /** La tabla guarda un solo tipo para los dos conceptos (ConceptosCcpet::guardar()). */
            isMezclada: ({ cuenta, tipoGeneral, tipoNomina }) => tipoGeneral !== "" && tipoGeneral !== tipoNomina && Boolean(form.valores[cuenta]?.general && form.valores[cuenta]?.nomina),
            filtrar(estado) {
                filtros.estado = estado;
                buscar();
            },
            limpiar() {
                Object.assign(filtros, TODAS);
                buscar();
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page icon="calculator" :title="titulo" :loading="isCargando" :statuses="estados" :status="filtros.estado" :results-title="resumen" :columns="COLUMNAS" :rows="visible" row-key="cuenta" empty="No se encontraron cuentas."
                dense :openable="false" @search="buscar" @clear="limpiar" @status="filtrar" @end="showMore">
                <template #note><ui-alert>{{ isEditable ? 'Escoja con qué concepto contable se registra cada cuenta de gasto. El de nómina es el que usa la liquidación.' : 'Solo puede consultar los conceptos.' }}</ui-alert></template>
                <template #filters><ui-input v-model="filtros.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Comienzo del código o nombre" /></template>
                <template #cell-cuenta="{ row, value }"><template v-if="row.clasifica">{{ value }}</template><strong v-else>{{ value }}</strong></template>
                <template #cell-nombre="{ row, value }">
                    <strong v-if="!row.clasifica">{{ value }}</strong>
                    <template v-else>{{ value }}<ui-status v-if="isMezclada(row)" tone="warning" label="Con los dos conceptos solo se encuentra el de nómina" /></template>
                </template>
                <template v-for="{ campo, tipo, nombre } in CONCEPTOS" :key="campo" #[\`cell-\${campo}\`]="{ row }">
                    <template v-if="row.clasifica && form.valores[row.cuenta] && (row[tipo] || row[campo])">
                        <campo-opcion v-if="isEditable" v-model="form.valores[row.cuenta][campo]" size="sm" :lista="opciones.conceptos[row[tipo]]" :aria-label="nombre + ' de la cuenta ' + row.cuenta" />
                        <template v-else>{{ textoEscogido(opciones.conceptos[row[tipo]], form.valores[row.cuenta][campo]) }}</template>
                    </template>
                </template>
            </ui-search-page>
        </app-frame>`,
});
