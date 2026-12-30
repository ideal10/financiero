/**
 * Contabilidad > Procesos > Comprobantes: Buscar (docs/es/contabilidad/comprobantes.md).
 * Opens a voucher by its category, type and number and, while it can change,
 * edits and annuls it.
 */
import { alert, can, confirm, formatDate, mountScreen, openDocument, page, toast, useToolbar, useUnsavedChanges } from "../../../stylebook/index.js";
import { faltasDe, problemaDe } from "./formulario.js";
import { api, desdeServidor, opcionDe, paraServidor } from "./linea.js";
import { LineasComprobante } from "./lineas_comprobante.js";

const { computed, onMounted, reactive, ref } = Vue;

const URL_BUSCAR = `${page.url}/contabilidad/procesos/comprobantes/buscar`;
const urlDe = (...partes) => [URL_BUSCAR, ...partes.map(encodeURIComponent)].join("/");

const ACTIVO = "1";
/** `fijo` of the types made by hand; the others belong to another module. */
const A_MANO = "N";
/** ComprobanteRepository::REVERSAL_TYPE_OFFSET */
const REVERSION = 2000;

const puedeGuardar = can("save");
const puedeAnular = can("void");

mountScreen({
    components: { LineasComprobante },
    setup() {
        const categorias = ref([]);
        const tipos = ref([]);
        const centros = ref([]);
        const categoria = ref("");
        /** The open voucher as it is saved; null while there is none. */
        const guardado = ref(null);
        const form = reactive({ fecha: "", concepto: "", lineas: [] });
        const cambios = reactive(useUnsavedChanges(() => [form.fecha, form.concepto, form.lineas.map(paraServidor)]));
        const isRevisado = ref(false);
        const isOcupado = ref(false);
        /** Only the last thing asked for is shown, whatever order the answers come in. */
        let turno = 0;

        const isActivo = computed(() => guardado.value?.estado === ACTIVO);
        const isDeAqui = computed(() => isActivo.value && guardado.value.fijo === A_MANO && !guardado.value.conciliacion);
        const isEditable = computed(() => puedeGuardar && isDeAqui.value && !guardado.value.reversion);
        const isAnulable = computed(() => puedeAnular && isDeAqui.value);
        const errores = computed(() => (isRevisado.value ? faltasDe(form) : {}));

        useToolbar(() => ({ save: isEditable.value, void: isAnulable.value, excel: guardado.value !== null, pdf: guardado.value !== null }));

        /** What can be done here, or why the voucher is only read. */
        const nota = computed(() => {
            if (!guardado.value) {
                return "Elija la categoría y el tipo: se abre el último comprobante. Después puede escribir otro número o pasar de uno a otro con las flechas.";
            }
            const { fijo, reversion, conciliacion } = guardado.value;
            if (!isActivo.value) {
                return "Este comprobante está anulado: solo se puede consultar.";
            }
            if (reversion) {
                return "Este comprobante tiene reversión: solo se puede consultar.";
            }
            if (conciliacion) {
                return `Este comprobante está en una conciliación bancaria cerrada: solo se puede consultar. Cuenta ${conciliacion.account}, del ${formatDate(conciliacion.date_from)} al ${formatDate(conciliacion.date_to)}, cerrada por ${conciliacion.closed_by} el ${conciliacion.closed_at}.`;
            }
            if (fijo !== A_MANO) {
                return "Este tipo de comprobante lo genera otro módulo: aquí solo se puede consultar.";
            }
            return puedeGuardar
                ? "Puede cambiar la fecha, el concepto y las líneas, y guardar. Los valores se escriben en la tabla; lo demás de una línea se abre con doble clic."
                : "No tiene permiso para cambiar comprobantes: solo se puede consultar.";
        });

        const ficha = computed(() => {
            if (!guardado.value) {
                return [];
            }
            const { fecha, concepto, reversion, conciliacion } = guardado.value;
            return [
                { label: "Fecha", value: fecha, format: "date" },
                ...(reversion ? [{ label: "Reversión", value: `${reversion.tipo_comp} - ${reversion.numerotipo}`, key: "reversion" }] : []),
                ...(conciliacion ? [{ label: "Conciliación bancaria", value: "Cerrada" }] : []),
                ...(isEditable.value ? [] : [{ label: "Concepto", value: concepto, wide: true }]),
            ];
        });

        function cerrar() {
            guardado.value = null;
            Object.assign(form, { fecha: "", concepto: "", lineas: [] });
            cambios.markSaved();
            window.history.replaceState(null, "", URL_BUSCAR);
        }

        /** Shows a voucher, the last of the type without a number; one that is not found leaves the page as it was. */
        async function abrir(tipo, numero = "") {
            const mio = ++turno;
            const respuesta = await api.post("dataComprobante", { tipo_comprobante: tipo, consecutivo: numero });
            if (mio !== turno) {
                return;
            }
            if (!respuesta.status) {
                alert({ title: respuesta.msg ?? (numero === "" ? "Este tipo no tiene comprobantes." : `El comprobante ${tipo} - ${numero} no existe.`), tone: "warning" });
                return;
            }
            const { arr_cabecera: cabecera, consecutivos } = respuesta;
            guardado.value = {
                tipo, numero: Number(cabecera.numerotipo), fecha: cabecera.fecha, concepto: cabecera.concepto, estado: cabecera.estado,
                fijo: respuesta.fijo, reversion: respuesta.rev_comprobante || null, conciliacion: respuesta.closed_reconciliation, numeros: consecutivos.map(({ id }) => Number(id)),
            };
            Object.assign(form, { fecha: cabecera.fecha, concepto: cabecera.concepto, lineas: respuesta.arr_items.map(desdeServidor) });
            cambios.markSaved();
            isRevisado.value = false;
            window.history.replaceState(null, "", urlDe(categoria.value, tipo, cabecera.numerotipo));
        }

        const recargar = () => abrir(guardado.value.tipo, guardado.value.numero);

        async function leerTipos(elegida) {
            const mio = ++turno;
            const respuesta = await api.post("tipoComprobantes", { categoria: elegida });
            if (mio !== turno) {
                return false;
            }
            if (!respuesta.tipo_comprobantes) {
                alert({ title: respuesta.msg, tone: "danger" });
                return false;
            }
            categoria.value = elegida;
            tipos.value = respuesta.tipo_comprobantes.map(({ codigo, nombre }) => opcionDe(codigo, nombre));
            return true;
        }

        async function elegirCategoria(elegida) {
            if (elegida !== categoria.value && await cambios.canDiscard() && await leerTipos(elegida)) {
                cerrar();
            }
        }

        async function elegirTipo(tipo) {
            if (await cambios.canDiscard()) {
                abrir(tipo);
            }
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                abrir(guardado.value.tipo, numero);
            }
        }

        const llave = () => ({ tipo_comprobante: guardado.value.tipo, consecutivo: guardado.value.numero });

        /** Asks the server for a change of the open voucher and shows how it was left. */
        async function cambiar(ruta, datos, fallo) {
            isOcupado.value = true;
            const respuesta = await api.post(ruta, datos);
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: fallo, message: respuesta.msg, tone: "danger" });
                return;
            }
            cambios.markSaved();
            toast.success(respuesta.msg);
            recargar();
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            const motivo = problemaDe(faltasDe(form), form.lineas);
            if (motivo) {
                alert({ title: "No se puede guardar todavía", message: motivo, tone: "warning" });
            } else if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
            } else if (await confirm({ title: "¿Guardar los cambios?", message: `Se actualizará el comprobante ${guardado.value.tipo} - ${guardado.value.numero}.`, confirmText: "Guardar" })) {
                cambiar("update", { ...llave(), fecha: form.fecha, concepto: form.concepto, items: JSON.stringify(form.lineas.map(paraServidor)) }, "No se guardó");
            }
        }

        async function anular() {
            const { tipo, numero } = guardado.value;
            if (!isOcupado.value && await cambios.canDiscard()
                && await confirm({ title: `¿Anular el comprobante ${tipo} - ${numero}?`, message: "Quedan anulados el comprobante y sus líneas, con sus valores.", tone: "danger", confirmText: "Anular el comprobante" })) {
                cambiar("anular", llave(), "No se anuló");
            }
        }

        async function exportar(ruta) {
            if (!cambios.isDirty || await confirm({ title: "Hay cambios sin guardar", message: "Se exportará el comprobante tal como está guardado.", confirmText: "Exportar lo guardado" })) {
                openDocument(api.urlOf(ruta), llave());
            }
        }

        const acciones = { save: guardar, void: anular, excel: () => exportar("excelBuscar"), pdf: () => exportar("pdfBuscar") };

        onMounted(async () => {
            const { categoria: pedida, tipo, numero } = page.screen;
            const respuesta = await api.post("getInitialSearch");
            if (!respuesta.categorias) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            categorias.value = respuesta.categorias.map(({ id, nombre }) => ({ value: id, label: nombre }));
            centros.value = respuesta.centro_costos.map(({ id_cc: codigo, nombre }) => opcionDe(codigo, nombre));
            if (pedida && await leerTipos(pedida) && tipo) {
                abrir(tipo, numero);
            }
        });

        return {
            categorias, tipos, centros, categoria, guardado, form, cambios, errores, isEditable, nota, ficha,
            elegirCategoria, elegirTipo, irA,
            hacer: (accion) => acciones[accion](),
            titulo: computed(() => (guardado.value ? `${isEditable.value ? "Editar" : "Ver"} Comprobante Contable` : "Buscar Comprobantes Contables")),
            estado: computed(() => (guardado.value ? (isActivo.value ? { label: "Activo", tone: "success" } : { label: "Anulado", tone: "danger" }) : null)),
            anterior: computed(() => guardado.value?.numeros.findLast((numero) => numero < guardado.value.numero) ?? null),
            siguiente: computed(() => guardado.value?.numeros.find((numero) => numero > guardado.value.numero) ?? null),
            urlReversion: computed(() => urlDe(categoria.value, Number(guardado.value.tipo) + REVERSION, guardado.value.numero)),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" :dirty="cambios.isDirty" label="Consecutivo" :number="guardado?.numero ?? null" :previous="anterior" :next="siguiente" :status="estado" :data="ficha" :note="nota" @go="irA">
                <template #data-reversion="{ item }"><a class="ui-link" :href="urlReversion" target="_blank" rel="noopener" title="Abrir la reversión en otra pestaña">{{ item.value }}</a></template>
                <ui-panel>
                    <ui-form-grid>
                        <ui-combobox label="Categoría" placeholder="Seleccione" :model-value="categoria" :options="categorias" @update:model-value="elegirCategoria" />
                        <ui-combobox class="ui-span-2" label="Tipo de comprobante" :placeholder="categoria ? 'Seleccione' : 'Elija primero la categoría'" :disabled="!categoria" :model-value="guardado?.tipo ?? ''" :options="tipos" @update:model-value="elegirTipo" />
                        <template v-if="isEditable">
                            <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                            <ui-input v-model="form.concepto" class="ui-span-2" label="Concepto" required autocomplete="off" placeholder="Descripción del comprobante contable" :error="errores.concepto" />
                        </template>
                    </ui-form-grid>
                </ui-panel>
                <template #bottom>
                    <lineas-comprobante v-if="guardado" :key="guardado.tipo + '-' + guardado.numero + '-' + isEditable" v-model="form.lineas" :centros="centros" :editable="isEditable" />
                </template>
            </ui-form-page>
        </app-frame>`,
});
