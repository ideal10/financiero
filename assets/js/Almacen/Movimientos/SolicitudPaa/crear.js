/** Almacén > Plan anual de adquisiciones > Solicitudes: Crear (docs/es/almacen/solicitudes-paa.md). */
import { alert, confirm, mountScreen, useUnsavedChanges } from "../../../stylebook/index.js";
import { errorDe } from "../PlanAdquisiciones/paa.js";
import { CodigosSolicitud } from "./codigos_solicitud.js";
import { FormularioSolicitud } from "./formulario_solicitud.js";
import { Solicitante } from "./solicitante.js";
import { api, urlDe, useSolicitud } from "./solicitud.js";

const { onMounted, reactive, ref } = Vue;

const TIPOS = [
    { value: "C", label: "Certificado", description: "Certificar todo o parte del valor en la vigencia de un PAA." },
    { value: "M", label: "Modificación", description: "Cambiar los datos de un PAA, aunque ya tenga certificados." },
];
const COLUMNAS_PAA = [
    { key: "number", label: "Código", align: "center", fit: true },
    { key: "description", label: "Descripción", secondary: "responsible" },
    { key: "current_year", label: "Valor en la vigencia", format: "money", fit: true },
    { key: "available", label: "Disponible", format: "money", fit: true },
];

mountScreen({
    components: { CodigosSolicitud, FormularioSolicitud, Solicitante },
    setup() {
        const solicitud = useSolicitud();
        const { datos } = solicitud;
        const vigencias = ref([]);
        /** The year the entries are looked for in. */
        const vigencia = ref("");
        const cambios = reactive(useUnsavedChanges(solicitud.contenido));
        const isOcupado = ref(false);

        async function buscarPaas(texto) {
            const respuesta = await api.post("paas", { vigencia: vigencia.value, buscar: texto }, { quiet: true });
            if (!respuesta.status) {
                throw new Error(respuesta.msg);
            }
            return respuesta.data;
        }

        async function elegirPaa({ id }) {
            const respuesta = await api.post("paa", { id });
            if (respuesta.status) {
                solicitud.elegirPaa(respuesta);
            } else {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        }

        async function guardar() {
            if (isOcupado.value || !solicitud.estaCompleta()) {
                return;
            }
            const que = solicitud.isCertificado.value ? "el certificado" : "la modificación";
            if (!await confirm({ title: `¿Solicitar ${que} del PAA ${datos.paa.number}?`, message: "Queda pendiente de aprobación.", confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await solicitud.enviar(0);
            isOcupado.value = false;
            if (respuesta) {
                cambios.leaveTo(urlDe(respuesta.id));
            }
        }

        onMounted(async () => {
            const respuesta = await api.post("datos-iniciales");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            const actual = respuesta.fecha.slice(0, 4);
            solicitud.cargarOpciones(respuesta);
            vigencias.value = respuesta.vigencias;
            vigencia.value = respuesta.vigencias.includes(actual) ? actual : (respuesta.vigencias[0] ?? "");
            datos.certificado.date = respuesta.fecha;
            cambios.markSaved();
        });

        const { empleados, catalogos, senalados } = solicitud;
        return { TIPOS, COLUMNAS_PAA, datos, empleados, catalogos, senalados, vigencias, vigencia, cambios, errorDe, buscarPaas, elegirPaa, guardar };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page title="Crear solicitud del PAA" icon="tasks" :dirty="cambios.isDirty" note="Elija qué solicita, quién lo hace y sobre cuál PAA. Queda pendiente hasta que el almacenista la apruebe: mientras tanto puede cambiarla y descargarla en PDF para firmarla.">
                <template #top>
                    <ui-panel title="¿Qué solicita?">
                        <ui-option-cards v-model="datos.tipo" aria-label="Tipo de solicitud" :options="TIPOS" />
                        <ui-form-grid :columns="2">
                            <solicitante v-model="datos.empleado" :empleados="empleados" :error="errorDe(senalados, 'empleado')" />
                            <ui-lookup label="PAA" required title="Elegir el PAA" placeholder="Clic para buscar por código, descripción o responsable" search-placeholder="Código, descripción o responsable" :columns="COLUMNAS_PAA" :search="buscarPaas"
                                code-key="number" name-key="description" row-key="id" :error="errorDe(senalados, 'paa')" :model-value="datos.paa" @update:model-value="elegirPaa">
                                <template #filters="{ search }"><ui-select v-model="vigencia" label="Vigencia" :options="vigencias" @update:model-value="search()" /></template>
                            </ui-lookup>
                        </ui-form-grid>
                    </ui-panel>
                </template>
                <formulario-solicitud v-if="datos.paa" :datos="datos" :catalogos="catalogos" :faltantes="senalados" />
                <template v-if="datos.paa" #aside><codigos-solicitud :datos="datos" :faltantes="senalados" /></template>
            </ui-form-page>
        </app-frame>`,
});
