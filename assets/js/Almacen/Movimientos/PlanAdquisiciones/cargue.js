/**
 * Almacén > Plan anual de adquisiciones > Cargue masivo: reads a plan file,
 * shows its lines with their errors to correct them, and saves them. The rules
 * are the server's (CarguePaaValidator): every correction is sent to it and it
 * answers what is still wrong (docs/es/almacen/cargue-paa.md).
 */
import { PAGE_SIZES, alert, confirm, formatMoney, mountScreen, server, useToolbar, useUnsavedChanges } from "../../../stylebook/index.js";
import { GRUPOS, coincide, paraEnviar, sumar } from "./linea_cargue.js";
import { api as apiPlan, opcionesDe } from "./paa.js";
import { TablaCargue } from "./tabla_cargue.js";

const { computed, onMounted, reactive, ref, watch } = Vue;

const api = server("almacen/movimientos/plan-adquisiciones/cargue");
const POR_PAGINA = 50;

mountScreen({
    components: { TablaCargue },
    setup() {
        const vigencias = ref([]);
        const catalogos = ref({ modalidades: [], fuentes: [], estados: [] });
        const vigencia = ref("");
        const fecha = ref("");
        const archivo = ref(null);
        /** The lines of the file; none until it is read. */
        const lineas = ref([]);
        /** The additional needs of the official format, which are not loaded. */
        const necesidades = ref(0);
        const grupo = ref("todas");
        const texto = ref("");
        const pagina = ref(1);
        const porPagina = ref(POR_PAGINA);
        const cambios = reactive(useUnsavedChanges(() => lineas.value.length > 0));
        const isRevisado = ref(false);
        const isOcupado = ref(false);

        cambios.markSaved();
        useToolbar(() => ({ save: lineas.value.length > 0 }));

        const del = (nombre) => lineas.value.filter(GRUPOS[nombre].incluye);
        const visibles = computed(() => del(grupo.value).filter((linea) => texto.value.trim() === "" || coincide(linea, texto.value)));
        const paginas = computed(() => (porPagina.value ? Math.max(1, Math.ceil(visibles.value.length / porPagina.value)) : 1));
        watch([grupo, texto, porPagina], () => { pagina.value = 1; });
        // A corrected line leaves its group, and the last page may go with it.
        watch(paginas, (total) => { pagina.value = Math.min(pagina.value, total); });

        async function leer() {
            isRevisado.value = true;
            if (isOcupado.value || !vigencia.value || !fecha.value || !archivo.value) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("leer", { vigencia: vigencia.value, archivo: archivo.value });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se pudo leer el archivo", message: respuesta.msg, tone: "danger" });
                return;
            }
            necesidades.value = respuesta.necesidades;
            texto.value = "";
            lineas.value = respuesta.lineas.map((linea) => ({ ...linea, editing: false }));
            grupo.value = del("incorrectas").length ? "incorrectas" : "todas";
        }

        async function cambiarArchivo() {
            if (await cambios.canDiscard()) {
                lineas.value = [];
                archivo.value = null;
                isRevisado.value = false;
            }
        }

        /** Asks the server what is still wrong with the lines just changed. */
        async function revisar(cambiadas) {
            const respuesta = await api.post("validar", { vigencia: vigencia.value, lineas: paraEnviar(cambiadas) }, { quiet: true });
            if (!respuesta.status) {
                alert({ title: "No se pudo revisar la línea", message: respuesta.msg, tone: "danger" });
                return;
            }
            const porFila = new Map(respuesta.lineas.map((linea) => [linea.row, linea]));
            cambiadas.forEach((linea) => Object.assign(linea, porFila.get(linea.row)));
        }

        /** A month, method or source chosen for a text the catalog lacks may go to every line with that text. */
        async function elegirEquivalente(linea, campo) {
            const escrito = linea[`${campo}_text`];
            const iguales = !linea.errors[campo] || escrito === "" ? [] : lineas.value.filter((otra) => otra !== linea && otra[`${campo}_text`] === escrito && otra.errors[campo]);
            const aTodas = iguales.length > 0 && await confirm({
                title: "¿Aplicar a las demás líneas?", message: `${iguales.length === 1 ? "Otra línea también dice" : `Otras ${iguales.length} líneas también dicen`} «${escrito}».`,
                confirmText: "Aplicar a todas", cancelText: "Solo a esta",
            });
            if (aTodas) {
                iguales.forEach((otra) => { otra[campo] = linea[campo]; });
            }
            revisar(aTodas ? [linea, ...iguales] : [linea]);
        }

        /** Including a line the plan already has means accepting it twice. */
        async function cambiarExclusion(linea) {
            if (!linea.excluded) {
                Object.assign(linea, { excluded: true, editing: false });
                return;
            }
            if (linea.existing_number && !await confirm({ title: "Esta línea ya existe", message: `El PAA ${linea.existing_number} tiene la misma descripción y el mismo valor.`, tone: "warning", confirmText: "Cargar de todas formas" })) {
                return;
            }
            Object.assign(linea, { accepts_existing: Boolean(linea.existing_number), excluded: false });
            revisar([linea]);
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            const [correctas, incorrectas, excluidas] = [del("correctas"), del("incorrectas"), del("excluidas")];
            if (incorrectas.length) {
                grupo.value = "incorrectas";
                texto.value = "";
                alert({ title: "No se puede guardar todavía", message: incorrectas.length === 1 ? "Queda una línea por corregir o excluir." : `Quedan ${incorrectas.length} líneas por corregir o excluir.`, tone: "warning" });
                return;
            }
            if (!correctas.length) {
                alert({ title: "No se puede guardar todavía", message: "Todas las líneas están excluidas.", tone: "warning" });
                return;
            }
            const cuantas = `${correctas.length} ${correctas.length === 1 ? "línea" : "líneas"}`;
            if (!await confirm({ title: `¿Cargar ${cuantas} a la vigencia ${vigencia.value}?`, message: `Suman ${formatMoney(sumar(correctas))}.${excluidas.length ? ` Por fuera quedan ${excluidas.length}.` : ""}`, confirmText: `Cargar ${cuantas}` })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("guardar", { vigencia: vigencia.value, fecha: fecha.value, archivo: archivo.value.name, lineas: paraEnviar(lineas.value) });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se cargó el plan", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: "Plan cargado", message: respuesta.msg, tone: "success", confirmText: "Ver el plan" });
            cambios.leaveTo(apiPlan.urlOf("buscar"));
        }

        onMounted(async () => {
            const respuesta = await api.post("datos-iniciales");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            const actual = respuesta.fecha.slice(0, 4);
            catalogos.value = { modalidades: opcionesDe(respuesta.modalidades), fuentes: opcionesDe(respuesta.fuentes), estados: respuesta.estados };
            vigencias.value = respuesta.vigencias;
            vigencia.value = respuesta.vigencias.includes(actual) ? actual : "";
            fecha.value = respuesta.fecha;
        });

        return {
            PAGE_SIZES, vigencias, catalogos, vigencia, fecha, archivo, lineas, necesidades, grupo, texto, pagina, porPagina, paginas, visibles, cambios, isOcupado,
            leer, cambiarArchivo, revisar, elegirEquivalente, cambiarExclusion, guardar,
            urlPlantilla: (tipo) => api.urlOf(`plantilla/${tipo}`),
            falta: (valor, mensaje) => (isRevisado.value && !valor ? mensaje : ""),
            deLaPagina: computed(() => (porPagina.value ? visibles.value.slice((pagina.value - 1) * porPagina.value, pagina.value * porPagina.value) : visibles.value)),
            grupos: computed(() => Object.entries(GRUPOS).map(([value, { label }]) => ({ value, label, count: del(value).length }))),
            vacio: computed(() => (grupo.value === "incorrectas" && !texto.value ? "No quedan líneas por corregir." : "Ninguna línea para mostrar.")),
            totales: computed(() => [
                { label: "Vigencia", value: vigencia.value },
                { label: "Total de las filas", value: sumar(lineas.value), format: "money" },
                { label: "Por cargar", value: sumar(lineas.value.filter(({ excluded }) => !excluded)), format: "money", strong: true },
            ]),
            nota: computed(() => ["Corrija las líneas incorrectas en la tabla o quítelas del cargue. Nada queda guardado hasta que presione Guardar.",
                necesidades.value && `El archivo trae ${necesidades.value} ${necesidades.value === 1 ? "necesidad adicional" : "necesidades adicionales"} (sección C) que no se cargarán: solo se cargan las adquisiciones planeadas.`].filter(Boolean).join(" ")),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page v-if="!lineas.length" title="Cargar PAA" icon="upload" note="Suba el plan en Excel. Antes de guardar podrá revisar cada línea y corregir los errores en esta pantalla." @submit="leer">
                <ui-panel title="Archivo del plan">
                    <ui-form-grid :columns="2">
                        <ui-select v-model="vigencia" label="Vigencia" placeholder="Seleccione" required :options="vigencias" :error="falta(vigencia, 'Elija la vigencia')" />
                        <ui-date-input v-model="fecha" label="Fecha de creación" required :error="falta(fecha, 'Elija la fecha de creación')" />
                        <ui-file-input v-model="archivo" class="ui-span-full" label="Archivo de Excel" required accept=".xls,.xlsx" :error="falta(archivo, 'Elija el archivo')" />
                    </ui-form-grid>
                    <template #footer><ui-button variant="primary" icon="search" label="Revisar archivo" type="submit" :loading="isOcupado" /></template>
                </ui-panel>
                <template #aside>
                    <ui-panel title="Plantillas" description="Las dos tienen las mismas columnas en el mismo orden. También puede subir el archivo original de Colombia Compra Eficiente.">
                        <ui-details :items="[
                            { label: 'Formato oficial', value: 'Información de la entidad, adquisiciones planeadas y necesidades adicionales. Solo se cargan las adquisiciones planeadas.', wide: true },
                            { label: 'Plantilla del sistema', value: 'Solo las adquisiciones planeadas.', wide: true },
                        ]" />
                        <template #footer>
                            <ui-button icon="download" label="Formato oficial" :href="urlPlantilla('oficial')" />
                            <ui-button icon="download" label="Plantilla del sistema" :href="urlPlantilla('sistema')" />
                        </template>
                    </ui-panel>
                </template>
            </ui-form-page>
            <div v-else class="ui-page">
                <ui-page-title title="Cargar PAA" icon="upload" :dirty="cambios.isDirty"><template #actions><ui-button icon="undo" label="Cambiar archivo" @click="cambiarArchivo" /></template></ui-page-title>
                <ui-alert tone="warning" hint>{{ nota }}</ui-alert>
                <ui-filters :buttons="false">
                    <ui-input v-model="texto" class="ui-span-2" label="Buscar en las líneas" type="search" placeholder="Fila, código, descripción o responsable" />
                    <ui-segmented v-model="grupo" class="ui-span-auto" label="Líneas" :options="grupos" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">Líneas: {{ visibles.length }}</h2><ui-summary :items="totales" /></div>
                <tabla-cargue :lineas="deLaPagina" :catalogos="catalogos" :empty="vacio" @revisar="revisar([$event])" @equivalente="elegirEquivalente" @excluir="cambiarExclusion" />
                <ui-pagination :page="pagina" :pages="paginas" :total="visibles.length" :per-page="porPagina" :per-page-options="PAGE_SIZES" @change="pagina = $event" @per-page="porPagina = $event" />
            </div>
        </app-frame>`,
});
