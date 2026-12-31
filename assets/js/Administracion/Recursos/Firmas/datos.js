/**
 * A document and who signs it, to read or to edit: the same in Crear and Ver
 * and in the window of Buscar.
 */
import { PagedLookup, alert, confirm, toDateInput } from "../../../stylebook/index.js";
import { ESTADOS, api } from "./firmas.js";

const COLUMNAS = [
    { key: "nombre", label: "Firmante", secondary: "documento", nowrap: true },
    { key: "cargo", label: "Cargo", width: "18rem" },
    { key: "desde", label: "Firma desde", format: "date", width: "11rem" },
    { key: "hasta", label: "Firma hasta", format: "date", width: "11rem" },
    { key: "orden", label: "Orden", align: "center", width: "6rem" },
];
const COLUMNAS_USUARIOS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "documento", label: "Documento", nowrap: true },
    { key: "cargo", label: "Cargo" },
];

export const firmaVacia = () => ({ nombre: "", modulo: "", fecha: "", estado: "1", firmantes: [] });

/** Tells the lines apart: a user can be more than once. */
let ultima = 0;
const linea = (datos) => ({ clave: ++ultima, ...datos });

/** The document as the form edits it, from the answer of `datos`. */
export const paraEditar = (firma) => ({ ...firma, firmantes: firma.firmantes.map(linea) });

/** Saves it; says why when it could not. */
export async function guardarFirma(id, firma) {
    const respuesta = await api.post("guardar", { id, ...firma, firmantes: JSON.stringify(firma.firmantes) });
    if (!respuesta.status) {
        alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
    }
    return respuesta;
}

export const DatosFirma = {
    components: { PagedLookup },
    props: {
        /** Reactive: the fields write in it. */
        firma: { type: Object, required: true },
        modulos: { type: Array, required: true },
        errores: { type: Object, required: true },
        editable: { type: Boolean, default: false },
    },
    data: () => ({ COLUMNAS, COLUMNAS_USUARIOS, ESTADOS, api }),
    methods: {
        leer: (usuario) => ({ ...usuario, code: usuario.documento, name: usuario.nombre }),
        /** Signs from today to the end of the year, unless it is changed. */
        agregar(usuario) {
            if (usuario) {
                const hoy = toDateInput(new Date());
                this.firma.firmantes.push(linea({ usuario: usuario.id, nombre: usuario.nombre, documento: usuario.documento, cargo: usuario.cargo, desde: hoy, hasta: `${hoy.slice(0, 4)}-12-31`, orden: "0" }));
            }
        },
        async quitar({ clave, nombre }) {
            if (await confirm({ title: `¿Quitar a ${nombre}?`, message: "Deja de firmar este documento cuando guarde.", tone: "danger", confirmText: "Quitar el firmante" })) {
                this.firma.firmantes = this.firma.firmantes.filter((firmante) => firmante.clave !== clave);
            }
        },
    },
    template: `
        <ui-panel title="Datos del documento">
            <ui-form-grid :columns="4">
                <ui-input v-model="firma.nombre" class="ui-span-2" label="Nombre del documento" required maxlength="200" autocomplete="off" :disabled="!editable" :error="errores.nombre" />
                <ui-select v-model="firma.modulo" label="Módulo" required placeholder="Seleccione" :options="modulos" :disabled="!editable" :error="errores.modulo" />
                <ui-date-input v-model="firma.fecha" label="Fecha" required :disabled="!editable" :error="errores.fecha" />
                <ui-segmented v-if="editable" v-model="firma.estado" label="Estado" :options="ESTADOS" :error="errores.estado" />
                <paged-lookup v-if="editable" class="ui-span-3" label="Agregar firmante" title="Buscar usuarios" placeholder="Documento del usuario" search-placeholder="Nombre, documento, usuario o perfil" :api="api" route="usuarios" :read="leer" :columns="COLUMNAS_USUARIOS" row-key="id" :model-value="null" @update:model-value="agregar" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel flush title="Firmantes" :count="firma.firmantes.length">
            <ui-alert v-if="errores.firmantes" tone="danger" :message="errores.firmantes[0]" />
            <ui-table bare caption="Firmantes" :columns="COLUMNAS" :rows="firma.firmantes" row-key="clave" :removable="editable" remove-text="Quitar el firmante" empty="Nadie firma este documento: su PDF sale con la firma en blanco." @remove="quitar">
                <template v-if="editable" #cell-cargo="{ row }"><ui-input v-model="row.cargo" icon="briefcase" maxlength="200" :aria-label="'Cargo de ' + row.nombre" /></template>
                <template v-if="editable" #cell-desde="{ row }"><ui-date-input v-model="row.desde" :aria-label="'Desde cuándo firma ' + row.nombre" /></template>
                <template v-if="editable" #cell-hasta="{ row }"><ui-date-input v-model="row.hasta" :aria-label="'Hasta cuándo firma ' + row.nombre" /></template>
                <template v-if="editable" #cell-orden="{ row }"><ui-input v-model="row.orden" inputmode="numeric" maxlength="4" :aria-label="'Orden de ' + row.nombre" /></template>
            </ui-table>
        </ui-panel>`,
};
