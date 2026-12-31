/**
 * «Agregar firmante»: the window that searches who signs. It looks like
 * <paged-lookup>, whose field opens with one click; this one opens with a double
 * click (or Enter on the field), and one click on a user says @escoger.
 */
import { PAGE_SIZES } from "../../../stylebook/index.js";
import { api } from "./firmas.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "documento", label: "Documento", nowrap: true },
    { key: "cargo", label: "Cargo" },
];
/** Milliseconds without typing before it searches, as in <ui-lookup>. */
const ESPERA = 300;

export const EscogerUsuario = {
    emits: ["escoger"],
    data: () => ({ COLUMNAS, PAGE_SIZES, isAbierta: false, isBuscando: false, texto: "", pagina: 1, paginas: 1, porPagina: PAGE_SIZES[0], total: 0, usuarios: [], error: "" }),
    created() {
        this.pedido = 0;
    },
    beforeUnmount() {
        clearTimeout(this.espera);
    },
    methods: {
        abrir() {
            Object.assign(this, { isAbierta: true, texto: "", usuarios: [] });
            this.buscar();
        },
        async buscar(pagina = 1) {
            clearTimeout(this.espera);
            const pedido = ++this.pedido;
            Object.assign(this, { pagina, isBuscando: true, error: "" });
            const respuesta = await api.post("usuarios", { search: this.texto, limite_pagina: this.porPagina || "", pagina_actual: pagina }, { quiet: true });
            // Only the last one asked for: a slow answer does not replace it.
            if (pedido === this.pedido) {
                Object.assign(this, { isBuscando: false, usuarios: respuesta.data ?? [], total: respuesta.total_records ?? 0, paginas: respuesta.total_pages ?? 1, error: respuesta.data ? "" : respuesta.msg });
            }
        },
        escribir(texto) {
            this.texto = texto;
            clearTimeout(this.espera);
            this.espera = setTimeout(() => this.buscar(), ESPERA);
        },
        escoger(usuario) {
            this.isAbierta = false;
            this.$emit("escoger", usuario);
        },
    },
    template: `
        <div class="ui-field">
            <button type="button" class="ui-lookup" aria-haspopup="dialog" title="Doble clic para buscar" @dblclick="abrir" @keydown.enter.prevent="abrir">
                <span class="ui-lookup__label">Agregar firmante</span>
                <span class="ui-lookup__empty">Documento del usuario</span>
            </button>
            <ui-modal v-model="isAbierta" title="Buscar usuarios" size="xl">
                <ui-form-row>
                    <ui-input :model-value="texto" class="ui-span-2" type="search" icon="search" autofocus autocomplete="off" label="Buscar" placeholder="Nombre, documento, usuario o perfil" @update:model-value="escribir" @keydown.enter.prevent="buscar()" />
                    <ui-pagination class="ui-span-full" :page="pagina" :pages="paginas" :per-page="porPagina" :per-page-options="PAGE_SIZES" @change="buscar" @per-page="porPagina = $event; buscar()" />
                </ui-form-row>
                <div class="ui-page__results"><span class="ui-field__hint">{{ error || (total === 1 ? '1 resultado' : total + ' resultados') }} · Clic en una fila para escogerla</span></div>
                <ui-table caption="Usuarios" :columns="COLUMNAS" :rows="usuarios" :loading="isBuscando" clickable max-height="50vh" @row-click="escoger" />
            </ui-modal>
        </div>`,
};
