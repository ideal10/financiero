/** Almacén > Inventario permanente > Entradas, Salidas y Traslados: Ver y reversar (docs/es/almacen/inventario.md). */
import { alert, formatDate, mountScreen, openDocument, page, toast, useToolbar } from "../../stylebook/index.js";
import { ESTADOS, api, cantidad, urlDe } from "./comun.js";

const { computed, onMounted, reactive, ref } = Vue;
const { titulo, hoy } = page.screen;

const COLUMNAS = [
    { key: "codigo", label: "Artículo", secondary: "nombre" },
    { key: "unidad", label: "Unidad", fit: true },
    { key: "referencia", label: "Serie o lote", fit: true },
    { key: "centro_costo", label: "Centro de costo", secondary: "centro_nombre" },
    { key: "cuenta", label: "Contrapartida", secondary: "cuenta_nombre" },
    { key: "cantidad", label: "Cantidad", align: "right", fit: true, format: cantidad },
    { key: "unitario", label: "Costo unitario", format: "money", fit: true },
    { key: "costo", label: "Costo", format: "money", fit: true },
];

mountScreen({
    setup() {
        /** El documento abierto; null hasta que se lee. */
        const documento = ref(null);
        const isVentana = ref(false);
        const isOcupado = ref(false);
        const reversion = reactive({ fecha: hoy, motivo: "" });
        /** Solo se muestra lo último que se pidió. */
        let turno = 0;

        useToolbar(() => ({ reverse: documento.value?.estado === "registrado", pdf: documento.value !== null }));

        async function abrir(id) {
            const mio = ++turno;
            const respuesta = await api.post("datos", { id });
            if (mio !== turno) {
                return;
            }
            if (!respuesta.status) {
                alert({ title: "No se pudo abrir el documento", message: respuesta.msg, tone: "warning" });
                return;
            }
            documento.value = respuesta.documento;
            window.history.replaceState(null, "", urlDe(`ver/${id}`));
        }

        /** Las flechas llevan al número; cada tipo de documento tiene los suyos. */
        async function irA(numero) {
            const respuesta = await api.post("numero", { tipo: documento.value.tipo, numero });
            if (respuesta.status) {
                abrir(respuesta.id);
            } else {
                alert({ title: respuesta.msg, tone: "warning" });
            }
        }

        async function reversar() {
            if (isOcupado.value) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("reversar", { id: documento.value.id, ...reversion });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se reversó", message: respuesta.msg, tone: "danger" });
                return;
            }
            isVentana.value = false;
            toast.success(respuesta.msg);
            abrir(documento.value.id);
        }

        const acciones = {
            reverse() {
                Object.assign(reversion, { fecha: hoy, motivo: "" });
                isVentana.value = true;
            },
            pdf: () => openDocument(urlDe("pdf"), { id: documento.value.id }),
            back: () => { window.location.href = urlDe(`buscar?documento=${documento.value?.id ?? page.screen.id}`); },
        };

        onMounted(() => abrir(page.screen.id));

        return {
            documento, isVentana, isOcupado, reversion, hoy, titulo, COLUMNAS, irA, reversar, urlDe,
            hacer: (accion) => acciones[accion](),
            estado: computed(() => (documento.value ? ESTADOS[documento.value.estado] : null)),
            totales: computed(() => (documento.value ? { costo: documento.value.costo } : null)),
            ficha: computed(() => {
                if (!documento.value) {
                    return [];
                }
                const { fecha, control_nombre: control, bodega, destino, tercero, tercero_nombre: nombre, dependencia, rp, soporte, comprobante, reversa, reversion: con, usuario, creado_en: creado, descripcion } = documento.value;
                return [
                    { label: "Fecha", value: fecha, format: "date" },
                    { label: "Control", value: control },
                    { label: destino ? "De la bodega" : "Bodega", value: bodega },
                    { label: "A la bodega", value: destino },
                    { label: "Tercero", value: `${tercero} ${nombre}`.trim() },
                    { label: "Dependencia", value: dependencia },
                    { label: "Registro presupuestal", value: rp },
                    { label: "Soporte", value: soporte },
                    { label: "Comprobante", value: comprobante },
                    { label: "Reversa el", value: reversa?.numero ?? "", key: "reversa" },
                    { label: "Reversado con el", value: con?.numero ?? "", key: "reversion" },
                    { label: "Registró", value: `${usuario}, ${formatDate(creado.slice(0, 10))} ${creado.slice(11, 16)}` },
                    { label: "Descripción", value: descripcion, wide: true },
                ].filter(({ value }) => value !== "");
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page icon="box" :title="titulo" :label="documento?.tipo_nombre ?? ''" :number="documento?.numero ?? null" :previous="documento?.anterior ?? null" :next="documento?.siguiente ?? null" :status="estado" :data="ficha"
                note="Un documento guardado no se edita. Si tiene un error, reverse este y registre otro." @go="irA">
                <template #data-reversa><a class="ui-link" :href="urlDe('ver/' + documento.reversa.id)" target="_blank">{{ documento.reversa.numero }}</a></template>
                <template #data-reversion><a class="ui-link" :href="urlDe('ver/' + documento.reversion.id)" target="_blank">{{ documento.reversion.numero }}</a></template>
                <template #bottom>
                    <ui-table caption="Artículos" :columns="COLUMNAS" :rows="documento?.lineas ?? []" :totals="totales" :loading="!documento" />
                </template>
            </ui-form-page>
            <ui-modal v-model="isVentana" :title="'Reversar ' + (documento?.tipo_nombre ?? '') + ' ' + (documento?.numero ?? '')">
                <ui-form-grid columns="1">
                    <ui-date-input v-model="reversion.fecha" label="Fecha de la reversión" required :max="hoy" />
                    <ui-textarea v-model="reversion.motivo" label="Motivo" required rows="3" :max="400" />
                </ui-form-grid>
                <ui-alert tone="warning">Se registra otro documento que devuelve el Kardex al mismo costo, y se reversa el comprobante si lo hay. No se puede deshacer.</ui-alert>
                <template #footer>
                    <ui-button label="Cerrar" @click="isVentana = false" />
                    <ui-button variant="danger" label="Reversar el documento" :loading="isOcupado" @click="reversar" />
                </template>
            </ui-modal>
        </app-frame>`,
});
