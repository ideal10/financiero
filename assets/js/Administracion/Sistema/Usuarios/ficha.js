/** The tab Ficha of a user: what to know of them, without repeating the card above. */
import { formatDate } from "../../../stylebook/index.js";

const { computed } = Vue;

const COLUMNAS_FIRMAS = [
    { key: "documento", label: "Documento" },
    { key: "cargo", label: "Cargo con que firma" },
    { key: "desde", label: "Desde", format: "date", fit: true },
    { key: "hasta", label: "Hasta", format: "date", fit: true },
    { key: "vigente", label: "Estado", align: "center", fit: true },
];
const COLUMNAS_PERMISOS = [
    { key: "opcion", label: "Opción" },
    { key: "lugar", label: "Ubicación" },
    { key: "perfil", label: "Permite el perfil", align: "center", fit: true },
    { key: "usuario", label: "Permite el usuario", align: "center", fit: true },
];

/** "30/12/2026 · 8:07 a. m.", from "2026-12-30 08:07:11". */
function fechaYHora(momento) {
    const [fecha, hora] = momento.split(" ");
    const [horas, minutos] = hora.split(":");
    return `${formatDate(fecha)} · ${horas % 12 || 12}:${minutos} ${horas < 12 ? "a. m." : "p. m."}`;
}

export const FichaUsuario = {
    props: {
        /** The answer of `datos`. */
        datos: { type: Object, required: true },
        /** Whether what they did can be seen. */
        auditoria: { type: Boolean, default: false },
    },
    emits: ["auditoria"],
    setup: (props) => ({
        COLUMNAS_FIRMAS, COLUMNAS_PERMISOS,
        tonoDe: (permite) => (permite === "Ninguno" ? "neutral" : "success"),
        generales: computed(() => {
            const { usuario, vigencia } = props.datos;
            return [
                { label: "Usuario", value: usuario.usuario },
                { label: "Documento", value: usuario.documento },
                { label: "Correo", value: usuario.correo },
                { label: "Vigencia actual", value: vigencia?.anio || "Sin asignar" },
                { label: "Modifica documentos desde", value: vigencia?.desde ? formatDate(vigencia.desde) : "Sin asignar" },
            ];
        }),
        permisos: computed(() => props.datos.individuales.map((permiso) => ({ ...permiso, lugar: `${permiso.modulo} / ${permiso.seccion}` }))),
        ingreso: computed(() => (props.datos.ultimo_ingreso ? `Último ingreso: ${fechaYHora(props.datos.ultimo_ingreso)}` : "Sin registros de ingreso")),
        registros: computed(() => (props.datos.registros === 1 ? "1 operación registrada" : `${props.datos.registros.toLocaleString("en-US")} operaciones registradas`)),
    }),
    template: `
        <div class="ui-page__body"><ui-panels single>
            <ui-panel title="Información general" icon="user">
                <template #actions><div><span class="ui-secondary">{{ ingreso }}</span><ui-button v-if="auditoria" icon="history" :label="'Consultar Auditoría (' + registros + ')'" title="Lo que ha hecho este usuario" @click="$emit('auditoria')" /></div></template>
                <ui-details :items="generales" />
            </ui-panel>
            <ui-form-grid columns="4"><ui-panel flush :class="permisos.length ? 'ui-span-3' : 'ui-span-full'" title="Permisos individuales" icon="shield" :count="permisos.length" :description="datos.administrador ? 'Es el administrador principal: tiene todos los permisos.' : permisos.length ? 'Las opciones en que no tiene lo mismo que su perfil.' : 'Tiene los mismos permisos de su perfil.'">
                <ui-table v-if="permisos.length && !datos.administrador" bare max-height="50vh" caption="Permisos individuales" :columns="COLUMNAS_PERMISOS" :rows="permisos">
                    <template #cell-perfil="{ row }"><ui-status :tone="tonoDe(row.perfil)" :label="row.perfil" /></template>
                    <template #cell-usuario="{ row }"><ui-status :tone="tonoDe(row.usuario)" :label="row.usuario" /></template>
                </ui-table>
            </ui-panel></ui-form-grid>
            <ui-panel flush title="Documentos que firma" icon="edit" :count="datos.firmas.length" :description="datos.firmas.length ? '' : 'No tiene firmas asignadas en Firmas pdf.'">
                <ui-table v-if="datos.firmas.length" bare caption="Documentos que firma" :columns="COLUMNAS_FIRMAS" :rows="datos.firmas">
                    <template #cell-vigente="{ row }"><ui-status :tone="row.vigente ? 'success' : 'neutral'" :label="row.vigente ? 'Vigente' : 'No vigente'" /></template>
                </ui-table>
            </ui-panel>
        </ui-panels></div>`,
};
