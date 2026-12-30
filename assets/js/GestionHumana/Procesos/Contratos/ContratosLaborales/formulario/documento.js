/** El contrato de trabajo: horario, obligaciones, cláusulas y el firmado. Solo lo tienen el trabajador oficial y el aprendiz. */
import { nuevaFila, quitarFila } from "../../../../../Parametrizacion/Nomina/comun/filas.js";
import { JORNADAS, TRAMOS, nombreDe, propsParte } from "../contrato.js";

const PARTES = { empleador: "Obligaciones del empleador", trabajador: "Obligaciones del trabajador" };
const MAXIMO = 10 * 1024 * 1024;

export const PanelDocumento = {
    props: {
        ...propsParte,
        /** La dirección del firmado que ya tiene, o nada. */
        anexo: { type: String, default: null },
    },
    data: () => ({ JORNADAS, PARTES, MAXIMO }),
    computed: {
        documento() {
            return this.contrato.form.documento;
        },
        tramos() {
            return TRAMOS.filter(({ jornada }) => jornada <= this.documento.jornada);
        },
        jornada() {
            const { horario } = this.documento;
            return [{ label: "Jornada", value: nombreDe(JORNADAS, this.documento.jornada) }, ...this.tramos.map(({ dias, inicio, final }) => ({ label: dias, value: `${horario[inicio]} a ${horario[final]}` }))];
        },
    },
    methods: {
        agregar(lista, datos) {
            lista.push(nuevaFila(datos));
        },
        quitar(lista, fila, pregunta, contenido) {
            quitarFila(lista, fila, pregunta, contenido);
        },
        leidas: (filas) => filas.map(({ texto }, orden) => ({ label: String(orden + 1), value: texto, wide: true })),
        clausulas: (filas) => filas.map(({ clausula, paragrafo }, orden) => ({ label: `Cláusula ${orden + 1}`, value: clausula + (paragrafo ? ` Parágrafo. ${paragrafo}` : ""), wide: true })),
    },
    template: `
        <ui-panel title="Jornada laboral">
            <ui-form-grid v-if="editable" :columns="2">
                <ui-select v-model="documento.jornada" class="ui-span-full" label="Jornada" required :options="JORNADAS" :error="errores.horario" />
                <template v-for="tramo in tramos" :key="tramo.jornada">
                    <ui-input v-model="documento.horario[tramo.inicio]" type="time" required :label="tramo.dias + ', desde'" />
                    <ui-input v-model="documento.horario[tramo.final]" type="time" required :label="tramo.dias + ', hasta'" />
                </template>
            </ui-form-grid>
            <ui-details v-else :items="jornada" />
        </ui-panel>
        <ui-panel v-for="(titulo, parte) in PARTES" :key="parte" :title="titulo" :count="documento[parte].length">
            <template v-if="editable">
                <ui-form-row v-for="(fila, orden) in documento[parte]" :key="fila.id">
                    <ui-textarea v-model="fila.texto" class="ui-span-3" rows="2" :label="'Obligación ' + (orden + 1)" />
                    <ui-button variant="ghost" icon="trash" icon-only :label="'Quitar la obligación ' + (orden + 1)" @click="quitar(documento[parte], fila, '¿Quitar la obligación?', fila.texto)" />
                </ui-form-row>
                <ui-alert v-if="errores.obligaciones && !documento[parte].some(({ texto }) => texto.trim())" tone="danger">Escriba al menos una.</ui-alert>
                <ui-button-group><ui-button size="sm" icon="plus" @click="agregar(documento[parte], { texto: '' })">Agregar obligación</ui-button></ui-button-group>
            </template>
            <ui-details v-else :items="leidas(documento[parte])" />
        </ui-panel>
        <ui-panel title="Cláusulas" :count="documento.clausulas.length">
            <template v-if="editable">
                <template v-for="(fila, orden) in documento.clausulas" :key="fila.id">
                    <ui-form-row>
                        <ui-textarea v-model="fila.clausula" class="ui-span-3" rows="3" :label="'Cláusula ' + (orden + 1)" />
                        <ui-button variant="ghost" icon="trash" icon-only :label="'Quitar la cláusula ' + (orden + 1)" @click="quitar(documento.clausulas, fila, '¿Quitar la cláusula?', fila.clausula)" />
                    </ui-form-row>
                    <ui-textarea v-model="fila.paragrafo" rows="2" :label="'Parágrafo de la cláusula ' + (orden + 1)" placeholder="Opcional" />
                </template>
                <ui-button-group><ui-button size="sm" icon="plus" @click="agregar(documento.clausulas, { clausula: '', paragrafo: '' })">Agregar cláusula</ui-button></ui-button-group>
            </template>
            <ui-details v-else :items="clausulas(documento.clausulas)" />
        </ui-panel>
        <ui-panel title="Contrato firmado">
            <template v-if="anexo" #actions><ui-button size="sm" icon="external" :href="anexo" target="_blank">Ver el firmado</ui-button></template>
            <ui-file-input v-if="editable" v-model="contrato.form.pdf" :label="anexo ? 'Reemplazar por' : 'Adjuntar'" accept=".pdf" :max-size="MAXIMO" hint="Un PDF de hasta 10 MB. Se puede adjuntar después." :error="errores.pdf" />
            <ui-details v-else :items="[{ label: 'Archivo', value: contrato.form.pdf?.name ?? (anexo ? 'Adjunto' : 'No se ha adjuntado') }]" />
        </ui-panel>`,
};
