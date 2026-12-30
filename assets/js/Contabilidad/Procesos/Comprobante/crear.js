/** Contabilidad > Procesos > Comprobantes: Crear (docs/es/contabilidad/comprobantes.md). */
import { alert, confirm, formatDate, mountScreen, openDocument, page, toDateInput, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { faltasDe, problemaDe } from "./formulario.js";
import { api, desdeServidor, opcionDe, paraServidor } from "./linea.js";
import { LineasComprobante } from "./lineas_comprobante.js";

const { computed, onMounted, reactive, ref } = Vue;

/** The type it opens with: the voucher made by hand. */
const TIPO_MANUAL = "16";

mountScreen({
    components: { LineasComprobante },
    setup() {
        const tipos = ref([]);
        const centros = ref([]);
        const tipo = ref("");
        /** The number it would get now; saving takes it again. */
        const consecutivo = ref("");
        const form = reactive({ fecha: toDateInput(new Date()), concepto: "", lineas: [] });
        /** A line is written that is not in the voucher yet. */
        const isPendiente = ref(false);
        const plantilla = ref(null);
        const cambios = reactive(useUnsavedChanges(() => [form.fecha, form.concepto.trim(), form.lineas.map(paraServidor), isPendiente.value]));
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        /** The data is folded, to leave the height to the lines. */
        const isRecogido = ref(false);
        /** Only the number of the last type chosen is shown, whatever order the answers come in. */
        let turno = 0;

        const faltas = computed(() => ({ tipo: tipo.value ? "" : "Escoja el tipo de comprobante", ...faltasDe(form) }));

        /** What the folded card says of the voucher. */
        const resumen = computed(() => [tipos.value.find(({ value }) => value === tipo.value)?.label, consecutivo.value && `Consecutivo ${consecutivo.value}`, formatDate(form.fecha)].filter(Boolean).join(" · "));

        cambios.markSaved();

        async function elegirTipo(elegido) {
            const mio = ++turno;
            tipo.value = elegido;
            consecutivo.value = "";
            const respuesta = await api.post("getConsecutivo", { tipo_comprobante: elegido }, { quiet: true });
            if (mio === turno) {
                consecutivo.value = String(respuesta.consecutivo ?? "");
            }
        }

        /** The template replaces the lines there are. */
        async function cargarPlantilla() {
            const cuantas = form.lineas.length;
            if (isOcupado.value || (cuantas && !await confirm({ title: "¿Reemplazar las líneas?", message: `La plantilla reemplaza ${cuantas === 1 ? "la línea que ya agregó" : `las ${cuantas} líneas que ya agregó`}.`, confirmText: "Reemplazar las líneas" }))) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("cargueFormato", { file: plantilla.value });
            isOcupado.value = false;
            plantilla.value = null;
            if (!respuesta.status) {
                alert({ title: "No se cargó la plantilla", message: respuesta.msg, tone: "danger" });
                return;
            }
            form.lineas = respuesta.data.map(desdeServidor);
            toast.success(`Líneas cargadas: ${form.lineas.length}.`);
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            const motivo = problemaDe(faltas.value, form.lineas);
            if (motivo) {
                if (Object.values(faltas.value).some(Boolean)) {
                    isRecogido.value = false;
                }
                alert({ title: "No se puede guardar todavía", message: isPendiente.value ? `${motivo} Hay una línea escrita sin agregar.` : motivo, tone: "warning" });
                return;
            }
            const pregunta = isPendiente.value
                ? { title: "Hay una línea sin agregar", message: "Lo que escribió en la línea nueva no queda en el comprobante. Para incluirlo, agréguelo antes de guardar.", confirmText: "Guardar sin esa línea" }
                : { title: "¿Guardar el comprobante?", message: "El número se asigna al guardar.", confirmText: "Guardar" };
            if (!await confirm(pregunta)) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("save", { tipo_comprobante: tipo.value, fecha: form.fecha, concepto: form.concepto, items: JSON.stringify(form.lineas.map(paraServidor)) });
            if (!respuesta.status) {
                isOcupado.value = false;
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: `Comprobante ${tipo.value} - ${respuesta.consecutivo} guardado`, message: respuesta.msg, tone: "success" });
            cambios.leaveTo([`${page.url}/contabilidad/procesos/comprobantes/buscar`, respuesta.categoria, tipo.value, respuesta.consecutivo].join("/"));
        }

        onMounted(async () => {
            const respuesta = await api.post("getInitialData");
            if (!respuesta.tipo_comprobantes) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            tipos.value = respuesta.tipo_comprobantes.map(({ codigo, nombre }) => opcionDe(codigo, nombre));
            centros.value = respuesta.centro_costos.map(({ id_cc: codigo, nombre }) => opcionDe(codigo, nombre));
            if (tipos.value.some(({ value }) => value === TIPO_MANUAL)) {
                elegirTipo(TIPO_MANUAL);
            }
        });

        const acciones = { save: guardar };

        return {
            tipos, centros, tipo, consecutivo, form, isPendiente, plantilla, cambios, isOcupado, isRecogido, resumen, elegirTipo, cargarPlantilla,
            errores: computed(() => (isRevisado.value ? faltas.value : {})),
            hacer: (accion) => acciones[accion](),
            descargarPlantilla: () => openDocument(api.urlOf("excelFormato"), {}),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page title="Crear Comprobante Contable" :dirty="cambios.isDirty" note="Escriba cada línea y oprima Enter para agregarla, o cárguelas con la plantilla. En la tabla se cambian los valores; lo demás de una línea se abre con doble clic.">
                <ui-panel class="ui-fold" :class="{ 'ui-fold--folded': isRecogido }" :title="isRecogido ? resumen || 'Datos del comprobante' : ''">
                    <ui-form-grid v-show="!isRecogido">
                        <ui-combobox class="ui-span-2" label="Tipo de comprobante" required placeholder="Seleccione" :model-value="tipo" :options="tipos" :error="errores.tipo" @update:model-value="elegirTipo" />
                        <ui-input label="Consecutivo" disabled :model-value="consecutivo" />
                        <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                        <ui-input v-model="form.concepto" class="ui-span-2" label="Concepto" required autocomplete="off" placeholder="Descripción del comprobante contable" :error="errores.concepto" />
                    </ui-form-grid>
                    <button type="button" class="ui-fold-handle" :title="isRecogido ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-label="isRecogido ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-expanded="String(!isRecogido)" @click="isRecogido = !isRecogido"><ui-icon name="chevron-up" size="sm" /></button>
                </ui-panel>
                <template #aside>
                    <ui-panel title="Cargar con plantilla">
                        <template #actions>
                            <ui-button size="sm" label="Descargar plantilla" @click="descargarPlantilla" />
                            <ui-button v-if="plantilla" size="sm" variant="primary" label="Cargar las líneas" :loading="isOcupado" @click="cargarPlantilla" />
                        </template>
                        <ui-file-input v-show="!isRecogido" v-model="plantilla" accept=".xlsx" aria-label="Plantilla diligenciada" placeholder="Elegir la plantilla diligenciada" />
                    </ui-panel>
                </template>
                <template #bottom>
                    <lineas-comprobante v-model="form.lineas" v-model:pendiente="isPendiente" :centros="centros" editable digitable />
                </template>
            </ui-form-page>
        </app-frame>`,
});
