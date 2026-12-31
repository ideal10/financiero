/** <ventana-certificados v-model :formulario>: adds one or several project certificates to the request. */
import { matchesWords } from "../../../../stylebook/index.js";
import { agregarCertificados, enGrupo, estaAgotado, gruposDe, leerCertificadosProyecto } from "./certificados.js";

const COLUMNAS = [
    { key: "number", label: "Certificado", secondary: "fecha", align: "center", fit: true },
    { key: "purpose", label: "Objeto" },
    { key: "proyectos", label: "Proyecto" },
    { key: "value", label: "Certificado por", format: "money" },
    { key: "available", label: "Por solicitar", format: "money" },
];

export const VentanaCertificados = {
    props: { modelValue: { type: Boolean, required: true }, formulario: { type: Object, required: true } },
    emits: ["update:modelValue"],
    data: () => ({ texto: "", grupo: "disponible", certificados: [], marcados: [], isLeyendo: false, isAgregando: false, COLUMNAS }),
    computed: {
        encontrados() {
            return this.certificados.filter((certificado) => matchesWords(certificado.busqueda, this.texto));
        },
        grupos() {
            return gruposDe(this.encontrados);
        },
        filas() {
            return enGrupo(this.encontrados, this.grupo);
        },
        /** Counts also the ones the search leaves out of sight. */
        resumen() {
            const ocultos = this.marcados.filter((id) => !this.filas.some((fila) => fila.id === id)).length;
            const cantidad = `${this.marcados.length} ${this.marcados.length === 1 ? "marcado" : "marcados"}`;
            return this.marcados.length ? cantidad + (ocultos ? ` (${ocultos} fuera de esta búsqueda)` : "") : "Ningún certificado marcado";
        },
    },
    watch: {
        async modelValue(isAbierta) {
            if (isAbierta) {
                Object.assign(this, { texto: "", grupo: "disponible", marcados: [], isLeyendo: true });
                this.certificados = await leerCertificadosProyecto(this.formulario) ?? [];
                this.isLeyendo = false;
            }
        },
    },
    methods: {
        estaAgregado(certificado) {
            return this.formulario.certificados.some(({ id }) => id === certificado.id);
        },
        noSePuede(certificado) {
            return estaAgotado(certificado) || this.estaAgregado(certificado);
        },
        tono(certificado) {
            return this.estaAgregado(certificado) ? "success" : certificado.similar.length ? "warning" : "";
        },
        /** Adds the one of the row, with the ones already checked. */
        elegir({ id }) {
            if (!this.isAgregando) {
                this.marcados = [...new Set([...this.marcados, id])];
                this.agregar();
            }
        },
        async agregar() {
            this.isAgregando = true;
            const isListo = await agregarCertificados(this.formulario, this.certificados.filter(({ id }) => this.marcados.includes(id)));
            this.isAgregando = false;
            if (isListo) {
                this.$emit("update:modelValue", false);
            }
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="xl" :title="'Agregar certificados de proyecto · vigentes de ' + formulario.vigencia" @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-row>
                <ui-input v-model="texto" class="ui-span-full" type="search" icon="search" autofocus autocomplete="off" label="Buscar" placeholder="Número, objeto, área, BPIN, proyecto, indicador o fuente" />
                <ui-segmented v-model="grupo" class="ui-span-full" :options="grupos" aria-label="Qué certificados ver" />
                <ui-alert class="ui-span-full" tone="warning" hint>Haga clic en uno para agregarlo. Si necesita varios, marque sus casillas y oprima Agregar. «Parece ya solicitado» son los que otra solicitud, sin certificado amarrado, ya pidió con los mismos rubros y valores.</ui-alert>
            </ui-form-row>
            <ui-table selectable clickable max-height="50vh" :columns="COLUMNAS" :rows="filas" :loading="isLeyendo" :selected="marcados" :row-disabled="noSePuede" :row-tone="tono"
                empty="Ningún certificado coincide. Pruebe con menos palabras o con otro grupo." @select="marcados = $event" @row-click="elegir">
                <template #cell-number="{ row }"><strong>{{ row.number }}</strong><span class="ui-secondary">{{ row.fecha }}</span></template>
                <template #cell-purpose="{ row }">{{ row.purpose }}<span class="ui-secondary">{{ row.nota }}</span><ui-badge v-if="estaAgregado(row)" tone="info" label="Ya está en la solicitud" /></template>
                <template #cell-proyectos="{ row }"><div v-for="proyecto in row.proyectos" :key="proyecto.codigo"><strong>{{ proyecto.codigo }}</strong> {{ proyecto.nombre }}</div><span class="ui-secondary">{{ row.lines.length === 1 ? '1 rubro' : row.lines.length + ' rubros' }}</span></template>
            </ui-table>
            <template #footer>
                <span role="status">{{ resumen }}</span>
                <ui-button v-if="marcados.length" label="Desmarcar" @click="marcados = []" />
                <ui-button variant="primary" :disabled="!marcados.length" :loading="isAgregando" :label="marcados.length > 1 ? 'Agregar ' + marcados.length + ' certificados' : 'Agregar certificado'" @click="agregar" />
            </template>
        </ui-modal>`,
};
