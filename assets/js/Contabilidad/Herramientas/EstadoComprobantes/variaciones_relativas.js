/**
 * Contabilidad > Estado de comprobantes > Variaciones relativas
 * (docs/es/contabilidad/variaciones-relativas.md). Each auxiliary account has
 * a note, of the fiscal year and period of the report.
 */
import { alert, confirm, formatNumber, mountScreen, toast } from "../../../stylebook/index.js";
import { InformePeriodo, abrirAuxiliar, leerDireccion, servidor, valor } from "./comun/informe.js";

const { reactive, ref } = Vue;

/** The length the note is asked for; a shorter one can be saved. */
const MINIMO_NOTA = 200;
const MAXIMO_NOTA = 900;

const api = servidor("VariacionesRelativas");

mountScreen({
    components: { InformePeriodo },
    setup() {
        const filtros = leerDireccion({ vigencias: "", periodos: "" });
        /** The accounts with a note: it changes without generating again. */
        const conNota = reactive(new Set());
        /** {linea, texto} of the note that is open; the filters are the ones of the report. */
        const nota = ref(null);
        const isGuardando = ref(false);
        let generados = {};

        /** The answer about the note of an account; null when it failed, once it says why. */
        async function pedir(ruta, { account: cuenta, note_balance: saldo }, extra = {}) {
            const respuesta = await api.post(ruta, { ...generados, cuenta, saldo, ...extra });
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "warning" });
                return null;
            }
            return respuesta;
        }

        function cerrar({ tiene_nota }) {
            conNota[tiene_nota ? "add" : "delete"](nota.value.linea.account);
            nota.value = null;
        }

        return {
            MINIMO_NOTA, MAXIMO_NOTA, filtros, conNota, nota, isGuardando,
            informe: {
                api,
                columnas: [
                    { key: "account", label: "Código", fit: true },
                    { key: "name", label: "Cuenta" },
                    valor("previous_balance", "Saldo final vigencia anterior"),
                    valor("current_balance", "Saldo final vigencia actual"),
                    valor("relative_variation", "Variación relativa"),
                    { key: "porcentaje", label: "Variación porcentual", align: "right", nowrap: true, fit: true },
                    { key: "nota", label: "Nota", align: "center", fit: true },
                ],
                obligatorios: { vigencias: "Escoja la vigencia", periodos: "Escoja el periodo" },
                nombre: ["cuenta", "cuentas"],
                vacio: "No hay cuentas con saldo en el periodo.",
                inicial: "Escoja la vigencia y el periodo y pulse Generar.",
                leer({ data: { lines, previous_total, current_total, fecha, fecha2 } }, pedidos) {
                    generados = pedidos;
                    conNota.clear();
                    lines.filter(({ has_note }) => has_note).forEach(({ account }) => conNota.add(account));
                    return {
                        lineas: lines.map((linea) => ({ ...linea, porcentaje: linea.percent_variation === null ? "" : `${formatNumber(linea.percent_variation, 2)} %` })),
                        totales: { name: "Total cuentas auxiliares", previous_balance: previous_total, current_balance: current_total },
                        periodo: { fecha, fecha2 },
                    };
                },
                abrir: (linea, { periodo }) => abrirAuxiliar(linea, periodo),
                textoAbrir: "Doble clic en una cuenta auxiliar para ver sus movimientos",
                convenciones: [{ label: "Sin variación porcentual", tone: "success" }],
                tono: ({ unchanged }) => (unchanged ? "success" : ""),
                negrita: ({ detail }) => !detail,
            },
            /** The latest year, when the address brings none. */
            alLeer({ vigencias }) {
                filtros.vigencias ||= String(vigencias[0] ?? "");
            },
            async abrirNota(linea) {
                const respuesta = await pedir("getNota", linea);
                if (respuesta) {
                    nota.value = { linea, texto: respuesta.nota ?? "" };
                }
            },
            async guardar() {
                isGuardando.value = true;
                const respuesta = await pedir("guardarNota", nota.value.linea, { nota: nota.value.texto });
                isGuardando.value = false;
                if (respuesta) {
                    cerrar(respuesta);
                    toast.success("Se guardó la nota.");
                }
            },
            async borrar() {
                if (!await confirm({ title: "¿Borrar la nota?", message: "Se borra la nota de la cuenta en esta vigencia y periodo.", tone: "danger", confirmText: "Borrar la nota" })) {
                    return;
                }
                const respuesta = await pedir("limpiarNota", nota.value.linea);
                if (respuesta) {
                    cerrar(respuesta);
                }
            },
        };
    },
    template: `
        <informe-periodo v-bind="informe" :filtros="filtros" @datos="alLeer">
            <template #filtros="{ datos, errores }">
                <ui-select v-model="filtros.vigencias" label="Vigencia" required :error="errores.vigencias" :options="(datos.vigencias ?? []).map(String)" />
                <ui-select v-model="filtros.periodos" label="Periodo" required placeholder="Seleccione" :error="errores.periodos" :options="(datos.periodos ?? []).map(({ id, name }) => ({ value: String(id), label: name }))" />
            </template>
            <template #cell-nota="{ row }"><ui-button v-if="row.detail" size="sm" icon-only :variant="conNota.has(row.account) ? 'primary' : 'ghost'" :icon="conNota.has(row.account) ? 'document' : 'edit'" :label="conNota.has(row.account) ? 'Ver la nota' : 'Escribir una nota'" @click="abrirNota(row)" /></template>
            <template #ventanas>
                <ui-modal v-if="nota" size="lg" :model-value="true" :title="'Nota de la cuenta ' + nota.linea.account" :description="nota.linea.name" @close="nota = null">
                    <ui-textarea v-model="nota.texto" label="Nota" rows="14" :max="MAXIMO_NOTA" :maxlength="MAXIMO_NOTA" :hint="'Mínimo ' + MINIMO_NOTA + ' caracteres'" />
                    <template #footer>
                        <ui-button variant="danger-outline" label="Borrar" @click="borrar" />
                        <ui-button variant="primary" label="Guardar" :loading="isGuardando" @click="guardar" />
                    </template>
                </ui-modal>
            </template>
        </informe-periodo>`,
});
