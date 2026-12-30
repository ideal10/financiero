/** Contabilidad > Procesos > Radicar destino de compra: Crear (docs/es/contabilidad/radicar-destino-compra.md). */
import { PagedLookup, alert, confirm, mountScreen, useUnsavedChanges } from "../../../stylebook/index.js";
import { DetalleRadicado } from "./detalle_radicado.js";
import { EnlaceContrato } from "./enlace_contrato.js";
import { DESTINO, api, datosDelRp, faltaDe, formularioVacio, paraServidor, rubroDesdeServidor, urlDe, valorRetenido } from "./radicado.js";

const { computed, onMounted, reactive, ref } = Vue;

const COLUMNAS_RP = [
    { key: "code", label: "RP", align: "center", fit: true },
    { key: "vigencia", label: "Vigencia", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", nowrap: true, fit: true },
    { key: "name", label: "Tercero", secondary: "tercero" },
    { key: "detalle", label: "Detalle" },
    { key: "valor", label: "Valor", format: "money", fit: true },
];
const ANIO = new Date().getFullYear();

mountScreen({
    components: { DetalleRadicado, EnlaceContrato, PagedLookup },
    setup() {
        const destinos = ref([]);
        const retenciones = ref([]);
        const vigencia = ref(ANIO);
        /** The number typed, which may not be the one loaded yet. */
        const numero = ref("");
        /** The RP to file, as the server gives it; null while there is none. */
        const rp = ref(null);
        const form = reactive(formularioVacio());
        const pestana = ref(DESTINO);
        const cambios = reactive(useUnsavedChanges(() => [rp.value?.consvigencia, paraServidor(form)]));
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        /** Only the last RP asked for is shown, whatever order the answers come in. */
        let turno = 0;

        cambios.markSaved();

        /** What was filled in belongs to the RP: with another one it starts again. */
        const puedeCambiarRp = async () => !form.rubros.some(({ destino }) => destino !== "")
            || confirm({ title: "¿Cambiar el registro presupuestal?", message: "Se perderán los destinos y las cuentas que ya escogió.", tone: "danger", confirmText: "Cambiar el registro" });

        function limpiar() {
            turno++;
            rp.value = null;
            numero.value = "";
            Object.assign(form, formularioVacio());
            isRevisado.value = false;
        }

        function mostrar({ rp: encontrado, detalle }) {
            const valorRp = Number(encontrado.valor);
            rp.value = encontrado;
            numero.value = encontrado.consvigencia;
            Object.assign(form, {
                valorRp, rubros: detalle.map(rubroDesdeServidor),
                retenciones: form.retenciones.map((retencion) => ({ ...retencion, valor: valorRetenido(valorRp, retencion.porcentaje) })),
            });
            pestana.value = DESTINO;
            isRevisado.value = false;
        }

        /** Loads an RP; one that cannot be filed says why and leaves the page as it was. */
        async function cargar(pedido) {
            const actual = rp.value?.consvigencia ?? "";
            if (pedido === actual) {
                return;
            }
            if (!await puedeCambiarRp()) {
                numero.value = actual;
                return;
            }
            if (pedido === "") {
                limpiar();
                return;
            }
            const mio = ++turno;
            const respuesta = await api.post("getDataRp", { rp: pedido, vigencia: vigencia.value });
            if (mio !== turno) {
                return;
            }
            if (respuesta.status) {
                mostrar(respuesta);
                return;
            }
            numero.value = rp.value?.consvigencia ?? "";
            alert({ title: `No se puede radicar el RP ${pedido}`, message: respuesta.msg, tone: "warning" });
        }

        async function elegirVigencia(elegida) {
            if (await puedeCambiarRp()) {
                vigencia.value = elegida;
                limpiar();
            }
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            const falta = rp.value ? faltaDe(form) : { mensaje: "Debe seleccionar un registro presupuestal." };
            if (falta) {
                pestana.value = falta.pestana ?? pestana.value;
                alert({ title: "No se puede guardar todavía", message: falta.mensaje, tone: "warning" });
                return;
            }
            if (!await confirm({ title: `¿Radicar el RP ${rp.value.consvigencia}?`, message: "El código del radicado se asigna al guardar.", confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("save", { vigencia: vigencia.value, rp: rp.value.consvigencia, ...paraServidor(form) });
            if (!respuesta.status) {
                isOcupado.value = false;
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: `Radicado ${respuesta.id} guardado`, message: respuesta.msg, tone: "success" });
            cambios.leaveTo(urlDe(`ver/${respuesta.id}`));
        }

        onMounted(async () => {
            const respuesta = await api.post("getDataCreate");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            destinos.value = respuesta.destinos_compra.map(({ codigo, nombre }) => ({ value: codigo, label: nombre }));
            retenciones.value = respuesta.retenciones;
        });

        return {
            COLUMNAS_RP, api, destinos, retenciones, vigencia, numero, rp, form, pestana, cambios, isRevisado, elegirVigencia, cargar, guardar,
            vigencias: [ANIO - 1, ANIO],
            leerRp: ({ consvigencia, vigencia: anio, fecha, tercero, nombre_tercero: nombre, detalle, valor }) => ({ id: `${anio}-${consvigencia}`, code: consvigencia, vigencia: anio, fecha, tercero, name: nombre ?? "", detalle, valor: Number(valor) }),
            elegido: computed(() => (rp.value ? { code: rp.value.consvigencia, name: rp.value.nombre_tercero ?? "" } : null)),
            ficha: computed(() => datosDelRp(rp.value)),
            errorRp: computed(() => (isRevisado.value && !rp.value ? "Escoja el registro presupuestal" : "")),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page title="Crear Destino de Compra" :dirty="cambios.isDirty" note="Escriba el número del RP o búsquelo. Después asigne a cada rubro su destino de compra y sus cuentas, y las retenciones. Si cambia el destino de un rubro, sus cuentas se escogen de nuevo.">
                <ui-panel title="Registro presupuestal">
                    <ui-form-grid>
                        <ui-select label="Vigencia" required :model-value="vigencia" :options="vigencias" @update:model-value="elegirVigencia" />
                        <ui-input v-model="numero" label="Número del RP" required inputmode="numeric" maxlength="9" autocomplete="off" placeholder="Escríbalo y pulse Enter" :error="errorRp" @change="cargar(numero.trim())" />
                        <paged-lookup :key="vigencia" :api="api" route="getDataRps" :extra="{ vigencia }" :read="leerRp" :columns="COLUMNAS_RP" row-key="id" label="Buscar el RP" title="Registros presupuestales por radicar" placeholder="Clic para buscarlo"
                            search-placeholder="Número, detalle o tercero" :model-value="elegido" @update:model-value="cargar($event.code)" />
                    </ui-form-grid>
                    <ui-details v-if="rp" :items="ficha">
                        <template #contrato><enlace-contrato :rp="rp" /></template>
                    </ui-details>
                </ui-panel>
                <template #bottom>
                    <detalle-radicado :key="rp?.consvigencia" v-model="pestana" :form="form" :destinos="destinos" :retenciones="retenciones" editable :revisado="isRevisado" empty="Elija un registro presupuestal para ver sus rubros." />
                </template>
            </ui-form-page>
        </app-frame>`,
});
