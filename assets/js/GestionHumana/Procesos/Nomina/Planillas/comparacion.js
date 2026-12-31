/** <comparacion-operador>: la planilla guardada frente al archivo del operador que se cargó en AMS. */
import { formatMoney, page } from "../../../../stylebook/index.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { api } from "./planilla.js";

const ESTADOS = {
    igual: { label: "Igual", tone: "success" },
    distinto: { label: "Diferente", tone: "warning" },
    planilla: { label: "No está en el archivo", tone: "danger" },
    operador: { label: "No está en la planilla", tone: "danger" },
};

export const ComparacionOperador = {
    props: { guardada: { type: Object, required: true } },
    data() {
        // El archivo es del mes que se pagó: la planilla puede tener fecha del siguiente.
        return { mes: this.guardada.pagos[0]?.mes ?? this.guardada.mes, grupo: "diferentes", respuesta: null, isCargando: false, cargue: page.screen.cargue };
    },
    computed: {
        columnas() {
            const { campos } = this.respuesta;
            return [{ key: "nombre", label: "Persona", width: "15rem" }, ...Object.entries(campos).map(([key, label]) => ({ key, label, align: "right", nowrap: true, fit: true })), { key: "estado", label: "Resultado", align: "center", fit: true }];
        },
        diferentes() {
            return this.respuesta.personas.filter(({ estado }) => estado !== "igual");
        },
        filas() {
            return (this.grupo === "diferentes" ? this.diferentes : this.respuesta.personas).map((una) => ({ ...una, id: `${una.documento}|${una.novedad}` }));
        },
        grupos() {
            return [{ value: "diferentes", label: `Con diferencias (${this.diferentes.length})` }, { value: "todos", label: `Todos (${this.respuesta.personas.length})` }];
        },
        mesEscrito() {
            return this.mes ? mesTexto(this.mes).toLowerCase() : "";
        },
    },
    watch: { mes: "comparar" },
    created() {
        this.comparar();
    },
    methods: {
        async comparar() {
            const { mes } = this;
            this.respuesta = null;
            if (!mes) {
                return;
            }
            this.isCargando = true;
            const respuesta = await api.post("comparar", { id: this.guardada.id, mes }, { quiet: true });
            // Solo cuenta el último mes que se escogió.
            if (mes === this.mes) {
                Object.assign(this, { respuesta, isCargando: false });
            }
        },
        estadoDe: (estado) => ESTADOS[estado],
        texto: (campo, valor) => (campo === "dias" ? String(valor) : formatMoney(valor, 0)),
        cargar() {
            window.open(this.cargue, "_blank");
        },
    },
    template: `
        <ui-form-row>
            <ui-input v-model="mes" type="month" label="Mes del archivo" required />
            <ui-button icon="upload" label="Cargar el archivo del operador" @click="cargar" />
            <ui-button icon="refresh" label="Comparar otra vez" :disabled="isCargando" @click="comparar" />
        </ui-form-row>
        <ui-loading v-if="isCargando" label="Consultando el archivo del operador" />
        <template v-else-if="respuesta">
            <ui-alert v-if="!respuesta.status" tone="danger" title="No se pudo comparar">{{ respuesta.msg }}</ui-alert>
            <ui-alert v-else-if="!respuesta.hay_archivo" tone="info" title="No hay archivo de ese mes">No se ha cargado el archivo del operador de {{ mesEscrito }}. Cárguelo y vuelva a comparar.</ui-alert>
            <template v-else>
                <ui-alert v-if="!diferentes.length" tone="success">La planilla y el archivo del operador coinciden.</ui-alert>
                <ui-segmented v-model="grupo" :options="grupos" aria-label="Qué personas ver" />
                <ui-table caption="La planilla frente al archivo del operador" :columns="columnas" :rows="filas" empty="No hay diferencias.">
                    <template #cell-nombre="{ row }"><strong>{{ row.nombre || row.documento }}</strong><span class="ui-secondary">{{ row.nombre ? row.documento + ' · ' : '' }}{{ row.novedad }}</span></template>
                    <template v-for="(etiqueta, campo) in respuesta.campos" :key="campo" #[\`cell-\${campo}\`]="{ row }">
                        <template v-if="row.diferencias.includes(campo)"><strong>{{ texto(campo, row.planilla[campo]) }}</strong><span class="ui-secondary">Oper. {{ texto(campo, row.operador[campo]) }}</span></template>
                        <template v-else>{{ texto(campo, row.planilla[campo]) }}</template>
                    </template>
                    <template #cell-estado="{ row }"><ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" /></template>
                </ui-table>
                <ui-alert tone="info">Arriba, el valor de la planilla; "Oper.", el del archivo. Los riesgos laborales no se comparan: el archivo no los trae.</ui-alert>
            </template>
        </template>`,
};
