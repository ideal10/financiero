/**
 * The buttons of a row in Buscar of Usuarios, Perfiles and Firmas pdf: edit, or
 * view without that permission, and delete. Without `url` the first one says @abrir.
 */
import { page } from "../../stylebook/index.js";

export const COLUMNA_ACCIONES = { key: "acciones", label: "Acciones", align: "center", fit: true };

export const AccionesFila = {
    props: { url: { type: String, default: "" }, nombre: { type: String, required: true } },
    emits: ["abrir", "eliminar"],
    setup: () => ({ modifica: page.screen.modifica, elimina: page.screen.elimina }),
    template: `
        <div class="ui-page__bar">
            <ui-button size="sm" icon-only :icon="modifica ? 'edit' : 'eye'" :label="(modifica ? 'Editar ' : 'Ver ') + nombre" :href="url" @click="url || $emit('abrir')" />
            <ui-button v-if="elimina" size="sm" icon-only variant="danger-outline" icon="trash" :label="'Eliminar ' + nombre" @click="$emit('eliminar')" />
        </div>`,
};
