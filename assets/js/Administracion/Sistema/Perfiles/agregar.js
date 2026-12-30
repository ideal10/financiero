/**
 * «Agregar usuario» of a profile: gives it to an existing user, who leaves the
 * profile they had, or goes to create a new one. What will change is said
 * before confirming, and the server checks it again.
 */
import { PAGE_SIZES, alert, toast } from "../../../stylebook/index.js";
import { api as usuarios } from "../Usuarios/usuarios.js";
import { api, estadoDe } from "./perfiles.js";

const COLUMNAS = [
    { key: "nombre", label: "Usuario", secondary: "usuario" },
    { key: "documento", label: "Documento", nowrap: true },
    { key: "perfil", label: "Perfil actual" },
    { key: "estado", label: "Estado", align: "center", fit: true },
];
/** The main administrator, who keeps their profile. */
const ADMINISTRADOR = 1;

export const VentanaAgregar = {
    props: {
        /** {id, nombre} of the profile, as saved. */
        perfil: { type: Object, required: true },
        /** Whether they may give it to an existing user, and create users. */
        asigna: { type: Boolean, default: false },
        crea: { type: Boolean, default: false },
    },
    /** @agregado: how the users of the profile are now. @nuevo: to create one. */
    emits: ["agregado", "nuevo"],
    data: () => ({ COLUMNAS, isAbierta: false, texto: "", filas: [], total: 0, pagina: 1, paginas: 1, isBuscando: false, isGuardando: false, elegido: null, turno: 0, espera: null }),
    computed: {
        aviso() {
            const { nombre, perfil, activo } = this.elegido;
            return `${nombre} pasa del perfil «${perfil || "Sin perfil"}» a «${this.perfil.nombre}»: un usuario solo puede tener uno. Recibe los permisos de este perfil y conserva los individuales que hoy tiene distintos.${activo ? "" : " Sigue inactivo."}`;
        },
    },
    watch: {
        texto() {
            clearTimeout(this.espera);
            this.espera = setTimeout(() => this.buscar(1), 300);
        },
    },
    beforeUnmount() {
        clearTimeout(this.espera);
    },
    methods: {
        estadoDe,
        noSePuede({ id, perfil_id: actual }) {
            return id === ADMINISTRADOR || actual === this.perfil.id;
        },
        /** Opens it, from outside. */
        abrir() {
            Object.assign(this, { isAbierta: true, texto: "", elegido: null });
            if (this.asigna) {
                this.buscar(1);
            }
        },
        async buscar(pagina) {
            const mio = ++this.turno;
            this.elegido = null;
            this.isBuscando = true;
            const respuesta = await usuarios.post("busqueda", { texto: this.texto, pagina, por_pagina: PAGE_SIZES[0] }, { quiet: true });
            if (mio !== this.turno) {
                return;
            }
            this.isBuscando = false;
            if (!respuesta.status) {
                alert({ title: "No se pudo buscar", message: respuesta.msg, tone: "danger" });
                return;
            }
            Object.assign(this, { filas: respuesta.data, total: respuesta.total, paginas: respuesta.paginas, pagina });
        },
        async asignar() {
            if (this.isGuardando || this.elegido === null) {
                return;
            }
            this.isGuardando = true;
            const respuesta = await api.post("asignar", { id: this.perfil.id, usuario: this.elegido.id, perfil_anterior: this.elegido.perfil_id });
            this.isGuardando = false;
            if (!respuesta.status) {
                alert({ title: "No se agregó", message: respuesta.msg, tone: "danger" });
                return;
            }
            this.isAbierta = false;
            toast.success(respuesta.msg);
            this.$emit("agregado", respuesta.usuarios);
        },
    },
    template: `
        <ui-modal v-model="isAbierta" size="lg" :title="'Agregar usuario a ' + perfil.nombre">
            <template v-if="asigna">
                <ui-input v-model="texto" type="search" icon="search" autofocus autocomplete="off" label="Seleccionar un usuario existente" placeholder="Nombre, documento, usuario, correo o perfil" />
                <ui-table clickable max-height="40vh" caption="Usuarios" :columns="COLUMNAS" :rows="filas" :loading="isBuscando" :current="elegido?.id" :row-disabled="noSePuede" empty="No se encontraron usuarios." @row-click="elegido = $event">
                    <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template>
                </ui-table>
                <ui-pagination v-if="paginas > 1" :page="pagina" :pages="paginas" @change="buscar" />
                <ui-alert v-if="elegido" tone="warning" :message="aviso" />
            </template>
            <div v-if="crea" class="ui-page__results">
                <span class="ui-field__hint">{{ asigna ? 'Si todavía no existe, créelo: queda con este perfil.' : 'El usuario que cree queda con este perfil.' }}</span>
                <ui-button icon="add" label="Nuevo usuario" @click="$emit('nuevo')" />
            </div>
            <template #footer>
                <ui-button label="Cancelar" @click="isAbierta = false" />
                <ui-button v-if="asigna" variant="primary" :label="elegido ? 'Asignar a este perfil' : 'Seleccione un usuario'" :disabled="!elegido || isGuardando" @click="asignar" />
            </template>
        </ui-modal>`,
};
