/**
 * Contabilidad > Procesos > Radicar destino de compra: Ver
 * (docs/es/contabilidad/radicar-destino-compra.md). While the filing is active,
 * whoever may update changes it and annuls it here.
 */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../stylebook/index.js";
import { DetalleRadicado } from "./detalle_radicado.js";
import { EnlaceContrato } from "./enlace_contrato.js";
import { DESTINO, api, datosDelRp, estadoDe, faltaDe, formularioVacio, paraServidor, retencionDesdeServidor, rubroDesdeServidor, urlDe } from "./radicado.js";

const { computed, onMounted, reactive, ref } = Vue;

const ACTIVO = "S";
const puedeEditar = can("save");

mountScreen({
    components: { DetalleRadicado, EnlaceContrato },
    setup() {
        const destinos = ref([]);
        const retenciones = ref([]);
        /** The filing as it is saved, with the codes of all; null until it is read. */
        const guardado = ref(null);
        const form = reactive(formularioVacio());
        const pestana = ref(DESTINO);
        const cambios = reactive(useUnsavedChanges(() => paraServidor(form)));
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        /** Only the last thing asked for is shown, whatever order the answers come in. */
        let turno = 0;

        const isEditable = computed(() => puedeEditar && guardado.value?.estado === ACTIVO);

        useToolbar(() => ({ save: isEditable.value, void: isEditable.value }));

        /** What can be done here, or why it is only read. */
        const nota = computed(() => {
            if (!guardado.value) {
                return "";
            }
            if (guardado.value.estado !== ACTIVO) {
                return `Este radicado está ${estadoDe(guardado.value.estado).label.toLowerCase()}: solo se puede consultar.`;
            }
            return puedeEditar
                ? "Puede cambiar el destino de compra, las cuentas y las retenciones. Los datos del RP no cambian. Si cambia el destino de un rubro, sus cuentas se escogen de nuevo."
                : "No tiene permiso para cambiar el radicado: solo se puede consultar.";
        });

        /** Shows a filing; one that is not found leaves the page as it was. */
        async function abrir(id) {
            const mio = ++turno;
            const respuesta = await api.post("getDataView", { id });
            if (mio !== turno) {
                return;
            }
            if (!respuesta.status) {
                alert({ title: `No se pudo abrir el radicado ${id}`, message: respuesta.msg, tone: "warning" });
                return;
            }
            const { cabecera, detalle, retenciones_radicadas: radicadas } = respuesta;
            destinos.value = respuesta.destinos_compra.map(({ codigo, nombre }) => ({ value: codigo, label: nombre }));
            retenciones.value = respuesta.retenciones;
            guardado.value = { ...cabecera, id: Number(cabecera.id), codigos: respuesta.consecutivos.map((consecutivo) => Number(consecutivo.id)) };
            Object.assign(form, { valorRp: Number(cabecera.valor), rubros: detalle.map(rubroDesdeServidor), retenciones: radicadas.map(retencionDesdeServidor), noAplica: radicadas.length === 0 });
            cambios.markSaved();
            isRevisado.value = false;
            window.history.replaceState(null, "", urlDe(`ver/${cabecera.id}`));
        }

        async function irA(id) {
            if (await cambios.canDiscard()) {
                abrir(id);
            }
        }

        /** Asks the server for a change of the filing and shows how it was left. */
        async function cambiar(ruta, datos, fallo) {
            isOcupado.value = true;
            const respuesta = await api.post(ruta, { id: guardado.value.id, ...datos });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: fallo, message: respuesta.msg, tone: "danger" });
                return;
            }
            cambios.markSaved();
            toast.success(respuesta.msg);
            abrir(guardado.value.id);
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            const falta = faltaDe(form);
            if (falta) {
                pestana.value = falta.pestana;
                alert({ title: "No se puede guardar todavía", message: falta.mensaje, tone: "warning" });
            } else if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
            } else if (await confirm({ title: "¿Guardar los cambios?", message: `Se actualizará el radicado ${guardado.value.id}.`, confirmText: "Guardar" })) {
                cambiar("update", paraServidor(form), "No se guardó");
            }
        }

        async function anular() {
            const { id, rp } = guardado.value;
            if (!isOcupado.value && await cambios.canDiscard()
                && await confirm({ title: `¿Anular el radicado ${id}?`, message: `Quedan anulados el radicado, sus cuentas y sus retenciones. Después se puede volver a radicar el RP ${rp}.`, tone: "danger", confirmText: "Anular el radicado" })) {
                cambiar("anular", {}, "No se anuló");
            }
        }

        const acciones = { save: guardar, void: anular, back: () => { window.location.href = urlDe(`buscar?documento=${guardado.value?.id ?? page.screen.id}`); } };

        onMounted(() => abrir(page.screen.id));

        return {
            destinos, retenciones, guardado, form, pestana, cambios, isRevisado, isEditable, nota, irA,
            hacer: (accion) => acciones[accion](),
            titulo: computed(() => `${isEditable.value ? "Editar" : "Ver"} Destino de Compra`),
            estado: computed(() => (guardado.value ? estadoDe(guardado.value.estado) : null)),
            ficha: computed(() => (guardado.value ? [{ label: "RP", value: `${guardado.value.rp} de ${guardado.value.vigencia}` }, ...datosDelRp(guardado.value)] : [])),
            anterior: computed(() => guardado.value?.codigos.findLast((codigo) => codigo < guardado.value.id) ?? null),
            siguiente: computed(() => guardado.value?.codigos.find((codigo) => codigo > guardado.value.id) ?? null),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" :dirty="cambios.isDirty" label="Código" :number="guardado?.id ?? null" :previous="anterior" :next="siguiente" :status="estado" :data="ficha" :note="nota" @go="irA">
                <template #data-contrato><enlace-contrato :rp="guardado" /></template>
                <template #bottom>
                    <detalle-radicado v-if="guardado" :key="guardado.id" v-model="pestana" :form="form" :destinos="destinos" :retenciones="retenciones" :editable="isEditable" :revisado="isRevisado" empty="El radicado no tiene rubros." />
                </template>
            </ui-form-page>
        </app-frame>`,
});
