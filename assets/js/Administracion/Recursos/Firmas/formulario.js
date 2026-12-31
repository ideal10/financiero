/**
 * Administración > Recursos > Firmas pdf > Crear and Ver
 * (docs/es/administracion/firmas.md): a document and who signs it.
 */
import { alert, can, mountScreen, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { DatosFirma, firmaVacia, guardarFirma, paraEditar } from "./datos.js";
import { api, estadoDe } from "./firmas.js";

const { computed, reactive, ref } = Vue;
const { id } = page.screen;
const isNuevo = id === 0;
const isEditable = can("save");

mountScreen({
    components: { DatosFirma },
    setup() {
        const firma = reactive(firmaVacia());
        const guardada = ref(null);
        const modulos = ref([]);
        const vecinos = ref({ anterior: null, siguiente: null });
        const errores = ref({});
        const error = ref("");
        const isGuardando = ref(false);
        const cambios = reactive(useUnsavedChanges(() => firma));

        async function abrir() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            Object.assign(firma, paraEditar(respuesta.firma));
            modulos.value = respuesta.modulos;
            vecinos.value = respuesta;
            errores.value = {};
            guardada.value = respuesta.firma;
            cambios.markSaved();
        }

        async function guardar() {
            if (isGuardando.value || guardada.value === null) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await guardarFirma(id, firma);
            isGuardando.value = false;
            errores.value = respuesta.errores ?? {};
            if (respuesta.status && isNuevo) {
                await alert({ title: respuesta.msg, tone: "success" });
                cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
            } else if (respuesta.status) {
                await abrir();
                toast.success(respuesta.msg);
            }
        }

        abrir();

        return {
            id, isNuevo, isEditable, firma, guardada, modulos, vecinos, errores, error, cambios,
            titulo: `${isNuevo ? "Crear" : isEditable ? "Editar" : "Ver"} firma pdf`,
            estado: computed(() => (guardada.value ? estadoDe(guardada.value.estado === "1") : null)),
            hacer: (accion) => ({ save: guardar }[accion]?.()),
            async ir(numero) {
                if (numero && await cambios.canDiscard()) {
                    cambios.leaveTo(api.urlOf(`ver/${numero}`));
                }
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title icon="edit" :title="titulo" :dirty="cambios.isDirty" />
                <ui-document-card v-if="!isNuevo && guardada" label="Código" :number="id" :previous="vecinos.anterior" :next="vecinos.siguiente" :status="estado" @go="ir" />
                <ui-alert v-if="error" tone="danger" :message="error" />
                <div v-if="guardada" class="ui-page__body">
                    <datos-firma :firma="firma" :modulos="modulos" :errores="errores" :editable="isEditable" />
                </div>
            </div>
        </app-frame>`,
});
