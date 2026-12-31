/** <ventana-notas ref :cuenta>: the notes of a voucher, or the general ones of the account. abrir() opens it. */
import { alert, confirm, formatDate, toast } from "../../../stylebook/index.js";
import { api } from "./conciliacion.js";

const { computed, reactive, ref } = Vue;

const COLUMNAS = [
    { key: "date", label: "Fecha", format: "date", fit: true },
    { key: "note", label: "Descripción" },
    { key: "debit", label: "Débito", format: "money", fit: true },
    { key: "credit", label: "Crédito", format: "money", fit: true },
];

const MOVIMIENTOS = [{ value: "debito", label: "Débito" }, { value: "credito", label: "Crédito" }];

/** A new note takes the date of what it is about. */
const notaVacia = (fecha = "") => ({ fecha, valor: null, nota: "", movimiento: "" });

export const VentanaNotas = {
    props: { cuenta: { type: String, required: true } },
    setup(props) {
        /** {fila, fecha}: the voucher, null for the general notes, and its date; null while the window is closed. */
        const asunto = ref(null);
        const notas = ref([]);
        const nueva = reactive(notaVacia());
        const isGuardando = ref(false);

        /** What tells the server whose notes they are. */
        const deQuien = ({ fila, fecha }) => ({
            cuenta: props.cuenta,
            tipo_nota: fila ? "D" : "G",
            tipo_comprobante: fila?.voucher_type ?? "",
            numero_comprobante: fila?.voucher_number ?? "",
            nombre_comprobante: fila?.voucher_type_name ?? "",
            fecha: fila?.date_display ?? fecha,
        });

        function avisar({ status, msg }) {
            if (!status) {
                alert({ title: msg, tone: "danger" });
            }
            return status;
        }

        function limpiar() {
            Object.assign(nueva, notaVacia(asunto.value.fecha));
        }

        async function leer(deCual) {
            const respuesta = await api.post("getNotas", deQuien(deCual));
            if (avisar(respuesta)) {
                notas.value = respuesta.data;
            }
            return respuesta.status;
        }

        return {
            COLUMNAS, MOVIMIENTOS, asunto, notas, nueva, isGuardando, limpiar,
            descripcion: computed(() => {
                const { fila, fecha } = asunto.value ?? {};
                const que = fila ? `${fila.voucher_type_name} No. ${fila.voucher_number}` : "Observación general";
                return `Cuenta ${props.cuenta} · ${formatDate(fecha)} · ${que}`;
            }),
            /** From outside. */
            async abrir(fila, fecha) {
                if (await leer({ fila, fecha })) {
                    asunto.value = { fila, fecha };
                    limpiar();
                }
            },
            async agregar() {
                if (isGuardando.value) {
                    return;
                }
                isGuardando.value = true;
                const { fecha: fecha_nota, ...nota } = nueva;
                const respuesta = await api.post("guardarNota", { ...deQuien(asunto.value), ...nota, fecha_nota });
                isGuardando.value = false;
                if (avisar(respuesta)) {
                    toast.success(respuesta.msg);
                    limpiar();
                    leer(asunto.value);
                }
            },
            async eliminar({ id }) {
                if (!await confirm({ title: "¿Eliminar la nota?", message: "No se puede recuperar.", tone: "danger", confirmText: "Eliminar la nota" })) {
                    return;
                }
                if (avisar(await api.post("eliminarNota", { id }))) {
                    toast.success("Nota eliminada");
                    leer(asunto.value);
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="asunto !== null" size="lg" title="Registro de Diferencias Conciliatorias" :description="descripcion" @close="asunto = null">
            <ui-form-grid columns="2">
                <ui-date-input v-model="nueva.fecha" label="Fecha" />
                <ui-money-input v-model="nueva.valor" label="Valor" />
                <ui-textarea v-model="nueva.nota" class="ui-span-full" label="Descripción" rows="3" />
                <ui-radio-group v-model="nueva.movimiento" label="Movimiento" inline :options="MOVIMIENTOS" />
            </ui-form-grid>
            <ui-button-group>
                <ui-button variant="primary" label="Agregar nota" :loading="isGuardando" @click="agregar" />
                <ui-button label="Limpiar campos" @click="limpiar" />
            </ui-button-group>
            <ui-table caption="Notas" max-height="40vh" :columns="COLUMNAS" :rows="notas" empty="No hay notas." removable remove-text="Eliminar la nota" @remove="eliminar" />
        </ui-modal>`,
};
