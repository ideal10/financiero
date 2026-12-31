/**
 * Contabilidad > Procesos > Conciliación bancaria (docs/es/tesoreria/conciliacion-bancaria.md).
 * The rows and balances come from Modules\Contabilidad\ConciliacionBancaria.
 * Opened with ?cod=&fec=&fec1=, as the Informe conciliación does, it
 * reconciles right away.
 */
import { alert, confirm, dateRange, formatDate, formatMoney, mountScreen, openDocument, page, toDateInput, toast, useRowBlocks, useToolbar, useUnsavedChanges } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { api } from "./conciliacion.js";
import { calcularSaldos } from "./saldos.js";
import { VentanaExtractos } from "./ventana_extractos.js";
import { VentanaNotas } from "./ventana_notas.js";
import { VentanaReabrir } from "./ventana_reabrir.js";

const { computed, onMounted, reactive, ref } = Vue;

const COLUMNAS_CUENTA = [
    { key: "bank_account", label: "Número de cuenta", nowrap: true, fit: true },
    { key: "holder_name", label: "Banco", secondary: "holder" },
    { key: "code", label: "Cuenta contable", nowrap: true, fit: true },
    { key: "name", label: "Nombre" },
    { key: "type", label: "Tipo", align: "center", fit: true },
];

const COLUMNAS = [
    { key: "line_id", label: "Id", fit: true },
    { key: "date", label: "Fecha", format: "date", fit: true },
    { key: "voucher_type_name", label: "Nombre comprobante", width: "15%" },
    { key: "voucher_number", label: "Nro", align: "center", fit: true },
    { key: "cost_center", label: "C.C", align: "center", fit: true },
    { key: "third_party_name", label: "Tercero", width: "18%" },
    { key: "concept", label: "Detalle", width: "22%" },
    { key: "debit", label: "Débito", format: "money", fit: true },
    { key: "credit", label: "Crédito", format: "money", fit: true },
    { key: "reconciliation_date", label: "Fecha conciliación", align: "center", fit: true },
    { key: "notas", label: "Registro", align: "center", fit: true },
    { key: "marca", label: "", align: "center", fit: true },
];

/** This month. */
function filtrosIniciales() {
    const hoy = new Date();
    return {
        cuenta: null,
        desde: toDateInput(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
        hasta: toDateInput(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0)),
    };
}

const aFila = (fila) => ({
    ...fila,
    concept: fila.concept.toLowerCase(),
    voucher_type_name: fila.voucher_type_name.toLowerCase(),
    third_party_name: fila.third_party_name.toLowerCase(),
});

mountScreen({
    components: { VentanaExtractos, VentanaNotas, VentanaReabrir },
    setup() {
        const cuentas = ref([]);
        const filtros = reactive(filtrosIniciales());
        /** What was reconciled last: {cuenta, desde, hasta, saldoInicial, saldoFinal, cierre}; null while there is nothing. */
        const conciliacion = ref(null);
        const filas = ref([]);
        const saldoExtracto = ref(null);
        /** {ruta, lista}: the latest bank statement and all of them. */
        const extractos = reactive({ ruta: "", lista: [] });
        const isVerConciliados = ref(false);
        const isExportarConciliados = ref(false);
        const isOcupado = ref(false);
        const isSinCuenta = ref(false);
        /** The window that is open: "extractos", "reabrir" or none. */
        const ventana = ref("");
        const notas = ref(null);

        const cierre = computed(() => conciliacion.value?.cierre ?? null);
        const saldos = computed(() => calcularSaldos(filas.value, conciliacion.value?.saldoFinal ?? 0, saldoExtracto.value ?? 0));
        const cambios = reactive(useUnsavedChanges(() => ({ extracto: saldoExtracto.value ?? 0, marcas: filas.value.map((fila) => fila.is_checked) })));
        const isDesactualizada = computed(() => conciliacion.value !== null && (conciliacion.value.desde !== filtros.desde || conciliacion.value.hasta !== filtros.hasta));

        /** The rows of each tab, where they were when it was reconciled: a switch does not move them. */
        const pendientes = computed(() => filas.value.filter((fila) => !fila.in_reconciled_tab));
        const conciliadas = computed(() => filas.value.filter((fila) => fila.in_reconciled_tab));
        const deLaPestana = computed(() => (isVerConciliados.value ? conciliadas.value : pendientes.value));
        const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => deLaPestana.value);

        useToolbar(() => ({
            save: conciliacion.value !== null && !cierre.value,
            pdf: conciliacion.value !== null,
            excel: filas.value.length > 0,
            excel_todos: filas.value.length > 0,
            auxiliar: filtros.cuenta !== null,
        }));

        /** The account and the period of what is on screen, as the server reads them. */
        const criterios = () => ({ cuenta: conciliacion.value.cuenta.code, fecha_inicial: conciliacion.value.desde, fecha_final: conciliacion.value.hasta });

        async function leerExtractos() {
            const { ruta, data } = await api.post("getExtractos", criterios());
            Object.assign(extractos, { ruta: ruta ?? "", lista: data ?? [] });
        }

        /** Reconciles without asking; what was on screen is lost. */
        async function leer({ cuenta, desde, hasta }) {
            isOcupado.value = true;
            const { status, msg, data } = await api.post("getConciliacion", { cuenta: cuenta.code, fecha_inicial: desde, fecha_final: hasta });
            if (status) {
                conciliacion.value = { cuenta, desde, hasta, saldoInicial: data.opening_balance, saldoFinal: data.closing_balance, cierre: data.closure };
                filas.value = data.entries.map(aFila);
                saldoExtracto.value = data.statement_balance;
                cambios.markSaved();
                window.history.replaceState(null, "", `?${new URLSearchParams({ cod: cuenta.code, fec: desde, fec1: hasta })}`);
                await leerExtractos();
            } else {
                alert({ title: "No se pudo conciliar", message: msg, tone: "danger" });
            }
            isOcupado.value = false;
        }

        /** Again, with the account and the period on screen. */
        const releer = () => leer(conciliacion.value);

        async function conciliar() {
            isSinCuenta.value = filtros.cuenta === null;
            if (!isSinCuenta.value && !isOcupado.value && await cambios.canDiscard()) {
                await leer({ ...filtros });
            }
        }

        /** The rows of another account do not stay under the one chosen. */
        async function elegirCuenta(cuenta) {
            if (isOcupado.value || !await cambios.canDiscard()) {
                return;
            }
            filtros.cuenta = cuenta;
            isSinCuenta.value = false;
            conciliacion.value = null;
            filas.value = [];
            saldoExtracto.value = null;
            Object.assign(extractos, { ruta: "", lista: [] });
            cambios.markSaved();
            await leer({ ...filtros });
        }

        async function guardar() {
            const { cuenta, desde, hasta } = conciliacion.value;
            if (isOcupado.value || !await confirm({ title: "¿Guardar la conciliación?", message: `Reemplaza la que está guardada de la cuenta ${cuenta.code} ${dateRange(desde, hasta)}.`, confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const { calculado, diferencia } = saldos.value;
            const respuesta = await api.post("guardar", {
                ...criterios(), extracto_calculado: calculado, extracto_banco: saldoExtracto.value ?? 0, diferencia: diferencia.toFixed(2), filas: JSON.stringify(filas.value),
            });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            toast.success(respuesta.msg);
            await releer();
        }

        /** It is closed as it is saved; the server checks again that it has no difference. */
        async function cerrar() {
            if (cambios.isDirty) {
                alert({ title: "Hay cambios sin guardar", message: "Guarde la conciliación antes de cerrarla.", tone: "warning" });
                return;
            }
            if (isOcupado.value || !await confirm({ title: "¿Cerrar la conciliación?", message: "Después no se podrá modificar, a menos que se reabra.", confirmText: "Cerrar la conciliación" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("cerrar", criterios());
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se cerró", message: respuesta.msg, tone: "danger" });
                return;
            }
            conciliacion.value.cierre = respuesta.data;
            toast.success(respuesta.msg);
        }

        /** The file is of what is on screen, saved or not. */
        function exportar(ruta, isTodos = false) {
            const { cuenta, saldoInicial, saldoFinal } = conciliacion.value;
            const actuales = saldos.value;
            openDocument(api.urlOf(ruta), {
                ...criterios(),
                nombre: cuenta.name,
                extracto_banco: saldoExtracto.value ?? 0,
                saldo_inicial: saldoInicial,
                saldo_final: saldoFinal,
                debito_noconciliado: actuales.debitoPendiente,
                credito_noconciliado: actuales.creditoPendiente,
                debito_conciliado: actuales.debitoConciliado,
                credito_conciliado: actuales.creditoConciliado,
                extracto_calculado: actuales.calculado,
                diferencia: actuales.diferencia.toFixed(2),
                conciliados: isExportarConciliados.value ? "1" : "0",
                todos: isTodos ? "1" : "0",
                filas: JSON.stringify(filas.value),
            });
        }

        const acciones = {
            save: guardar,
            pdf: () => exportar("pdf"),
            excel: () => exportar("excel"),
            excel_todos: () => exportar("excel", true),
            auxiliar: () => window.open(`${page.url}/contabilidad/reportes/auxiliar-cuenta?${new URLSearchParams({ cuenta: filtros.cuenta.code, fecha: filtros.desde, fecha2: filtros.hasta })}`, "_blank"),
        };

        /** What to do next, in red when something is in the way. */
        const aviso = computed(() => {
            if (conciliacion.value === null) {
                return { tone: "warning", hint: true, message: "Escoja las fechas y la cuenta, y pulse Conciliar." };
            }
            if (isDesactualizada.value) {
                const { desde, hasta } = conciliacion.value;
                return { tone: "danger", message: `Cambió las fechas: los movimientos y saldos que ve van ${dateRange(desde, hasta)}. Pulse Conciliar para actualizarlos.` };
            }
            if (cierre.value) {
                const { closed_by: usuario, closed_at: fecha, date_from: desde, date_to: hasta } = cierre.value;
                /* The closure may be of other dates that overlap these; it is the one that is reopened. */
                const periodo = desde === conciliacion.value.desde && hasta === conciliacion.value.hasta ? "" : ` El periodo cerrado va ${dateRange(desde, hasta)}.`;
                return { tone: "success", icon: "lock", title: "Conciliación cerrada", message: `La cerró ${usuario} el ${formatDate(fecha)}. Solo se puede consultar; para cambiarla hay que reabrirla.${periodo}` };
            }
            if (!saldos.value.isSinDiferencia) {
                return { tone: "danger", message: `Hay una diferencia de ${formatMoney(saldos.value.diferencia)} con el extracto. Revise el saldo del extracto y marque los movimientos que aparecen en él.` };
            }
            return { tone: "warning", message: `No hay diferencia con el extracto. ${cambios.isDirty ? "Guarde los cambios y después cierre la conciliación." : "Ya puede cerrar la conciliación."}` };
        });

        onMounted(async () => {
            const { status, msg, data } = await api.post("getCuentas");
            if (!status) {
                alert({ title: msg, tone: "danger" });
                return;
            }
            cuentas.value = data;
            const pedidos = new URLSearchParams(window.location.search);
            if (!pedidos.get("cod")) {
                return;
            }
            filtros.desde = pedidos.get("fec") ?? filtros.desde;
            filtros.hasta = pedidos.get("fec1") ?? filtros.hasta;
            const cuenta = data.find(({ code }) => code === pedidos.get("cod"));
            if (cuenta) {
                await elegirCuenta(cuenta);
            }
        });

        return {
            COLUMNAS, COLUMNAS_CUENTA, cuentas, filtros, conciliacion, saldoExtracto, extractos, isVerConciliados, isExportarConciliados, isOcupado, isSinCuenta, ventana, notas,
            cierre, saldos, cambios, isDesactualizada, visibles, mostrarMas, aviso,
            conciliar, elegirCuenta, cerrar, releer, leerExtractos,
            hacer: (accion) => acciones[accion](),
            puedeCerrar: computed(() => conciliacion.value !== null && !cierre.value && !isDesactualizada.value && saldos.value.isSinDiferencia),
            /** What a button that needs a reconciliation says while there is none. */
            espera: computed(() => (conciliacion.value === null ? "Primero concilie una cuenta" : "")),
            pestanas: computed(() => [{ value: false, label: "Sin conciliar", count: pendientes.value.length }, { value: true, label: "Conciliados", count: conciliadas.value.length }]),
            tarjetas: computed(() => {
                const { debitoPendiente, creditoPendiente, debitoConciliado, creditoConciliado, calculado, diferencia, isSinDiferencia } = saldos.value;
                const linea = (label, value) => ({ label, value, format: "money" });
                return [
                    { titulo: "Libros", lineas: [linea("Saldo inicial", conciliacion.value?.saldoInicial ?? 0), linea("Saldo final", conciliacion.value?.saldoFinal ?? 0)] },
                    { titulo: "No conciliados", lineas: [linea("Débito", debitoPendiente), linea("Crédito", creditoPendiente)] },
                    { titulo: "Conciliados", lineas: [linea("Débito", debitoConciliado), linea("Crédito", creditoConciliado)] },
                    {
                        titulo: "Extracto",
                        lineas: [linea("Saldo calculado", calculado), linea("Diferencia", diferencia)],
                        estado: conciliacion.value && (isSinDiferencia ? { tone: "success", label: "Conciliado" } : { tone: "danger", label: "No conciliado" }),
                    },
                ];
            }),
            totales: computed(() => {
                const { debitoPendiente, creditoPendiente, debitoConciliado, creditoConciliado } = saldos.value;
                return { concept: "Total", debit: isVerConciliados.value ? debitoConciliado : debitoPendiente, credit: isVerConciliados.value ? creditoConciliado : creditoPendiente };
            }),
            datosExtracto: computed(() => (conciliacion.value ? { ...criterios(), saldo: saldoExtracto.value ?? 0, saldo_calculado: saldos.value.calculado, diferencia: saldos.value.diferencia } : null)),
            isTodasMarcadas: computed(() => deLaPestana.value.length > 0 && deLaPestana.value.every((fila) => fila.is_checked)),
            /** As on the legacy screen, also the ones without a switch, which changes the totals but is not saved. */
            marcarTodas(isMarcada) {
                deLaPestana.value.forEach((fila) => { fila.is_checked = isMarcada; });
            },
            abrir({ voucher_category: categoria, voucher_type_code: tipo, voucher_number: numero }) {
                abrirComprobante(categoria, tipo, numero);
            },
            vacio: computed(() => (conciliacion.value ? "No hay movimientos en esta pestaña." : "Concilie una cuenta para ver sus movimientos.")),
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title title="Conciliar Cuenta Bancaria" icon="tasks" :dirty="cambios.isDirty && !cierre" />
                <ui-alert v-bind="aviso">
                    <template v-if="cierre && !isDesactualizada" #actions><ui-button size="sm" label="Reabrir conciliación" @click="ventana = 'reabrir'" /></template>
                </ui-alert>
                <ui-filters :buttons="false" @search="conciliar">
                    <period-field class="ui-span-2" v-model:from="filtros.desde" v-model:to="filtros.hasta" />
                    <ui-lookup class="ui-span-3" label="Cuenta" required title="Cuentas bancarias" placeholder="Clic para buscar la cuenta" search-placeholder="Número, banco, nombre o cuenta contable" :columns="COLUMNAS_CUENTA" :items="cuentas"
                        :error="isSinCuenta ? 'Escoja la cuenta que quiere conciliar' : ''" :model-value="filtros.cuenta" @update:model-value="elegirCuenta" />
                    <template #more>
                        <ui-form-row>
                            <ui-money-input v-model="saldoExtracto" label="Saldo extracto bancario" negative :disabled="!conciliacion || cierre !== null" @keydown.enter.prevent />
                            <ui-button-group class="ui-span-auto">
                                <ui-button type="submit" variant="primary" label="Conciliar" :loading="isOcupado" />
                                <ui-button icon="upload" label="Subir extracto" :title="espera" :disabled="!conciliacion" @click="ventana = 'extractos'" />
                                <ui-button v-if="extractos.ruta" icon="download" label="Descargar extracto" :href="extractos.ruta" target="_blank" />
                                <ui-button icon="document" label="Observaciones generales" :title="espera" :disabled="!conciliacion" @click="notas.abrir(null, conciliacion.desde)" />
                            </ui-button-group>
                            <ui-switch v-model="isExportarConciliados" class="ui-span-auto" label="Exportar conciliados" />
                            <ui-button v-if="puedeCerrar" variant="soft" icon="lock" label="Cerrar conciliación" @click="cerrar" />
                        </ui-form-row>
                        <ui-form-row>
                            <ui-panel v-for="{ titulo, lineas, estado } in tarjetas" :key="titulo" :title="titulo">
                                <template v-if="estado" #actions><ui-badge v-bind="estado" /></template>
                                <ui-details :items="lineas" />
                            </ui-panel>
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">Conciliar cuentas</h2>
                    <ui-segmented v-model="isVerConciliados" aria-label="Movimientos" :options="pestanas" />
                </div>
                <ui-table fill dense row-key="voucher_key" caption="Movimientos de la cuenta" :columns="COLUMNAS" :rows="visibles" :totals="totales" :empty="vacio" @end="mostrarMas">
                    <template #head-marca><ui-switch v-if="conciliacion && !cierre" aria-label="Marcar todos los movimientos de la pestaña" :model-value="isTodasMarcadas" @update:model-value="marcarTodas" /></template>
                    <template #cell-voucher_number="{ row, value }"><ui-button v-if="row.voucher_category !== ''" variant="link" size="sm" :label="value" title="Doble clic para ver el comprobante" @dblclick="abrir(row)" @keydown.enter="abrir(row)" /><template v-else>{{ value }}</template></template>
                    <template #cell-notas="{ row }"><ui-button variant="ghost" size="sm" icon="document" icon-only label="Notas" @click="notas.abrir(row, row.date)" /></template>
                    <template #cell-marca="{ row }"><ui-switch v-if="row.can_toggle && !cierre" v-model="row.is_checked" :aria-label="'Conciliar ' + row.voucher_type_name + ' ' + row.voucher_number" /></template>
                </ui-table>
            </div>
            <template v-if="conciliacion">
                <ventana-notas ref="notas" :cuenta="conciliacion.cuenta.code" />
                <ventana-extractos :model-value="ventana === 'extractos'" :datos="datosExtracto" :extractos="extractos.lista" :cerrada="cierre !== null" @update:model-value="ventana = ''" @cambio="leerExtractos" />
                <ventana-reabrir v-if="cierre" :model-value="ventana === 'reabrir'" :cuenta="conciliacion.cuenta.code" :cierre="cierre" @update:model-value="ventana = ''" @reabierta="releer" />
            </template>
        </app-frame>`,
});
