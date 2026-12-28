/**
 * Presupuesto > Solicitud de CDP: Crear and Ver (docs/es/presupuesto/solicitud-cdp.md).
 * Ver shows the steps of Crear, open at Revisar, while the request is pending
 * and has no CDP; after that only the date, the purpose and the future years
 * change.
 */
import { alert, can, confirm, formatMoney, mountScreen, page, toast, useSteps, useUnsavedChanges } from "../../../stylebook/index.js";
import { actualizarPaa, proponerCertificados } from "./formulario/certificados.js";
import { FechaSolicitud } from "./formulario/fecha_solicitud.js";
import { useFormulario } from "./formulario/formulario.js";
import { PasoRevisar } from "./formulario/paso_revisar.js";
import { PasoRubros } from "./formulario/paso_rubros.js";
import { PasoSolicitante } from "./formulario/paso_solicitante.js";
import { PasoSoporte } from "./formulario/paso_soporte.js";
import { VentanaPorAceptar, porAceptar } from "./formulario/por_aceptar.js";
import { PASOS, REVISAR, RUBROS, SOLICITANTE, SOPORTE, notasDe } from "./formulario/pasos.js";
import { paraGuardar } from "./formulario/requisitos.js";
import { ResumenSolicitud } from "./formulario/resumen.js";
import { VigenciasFuturas } from "./formulario/vigencias_futuras.js";
import { imprimir } from "./imprimir.js";
import { ESTADOS, api, urlDeCdp } from "./solicitud.js";

const { computed, onMounted, reactive, ref } = Vue;

const COMPONENTES = { [SOPORTE]: PasoSoporte, [RUBROS]: PasoRubros, [SOLICITANTE]: PasoSolicitante, [REVISAR]: PasoRevisar };

/** What the user may change of the open request. */
const TODO = "todo";
const PARTE = "parte";
const NADA = "nada";

mountScreen({
    components: { FechaSolicitud, ResumenSolicitud, VentanaPorAceptar, VigenciasFuturas },
    setup() {
        const { screen } = page;
        const isNueva = screen.numero === undefined;
        const formulario = useFormulario();
        const cambios = reactive(useUnsavedChanges(formulario.contenido));
        const pasos = reactive(useSteps(Object.values(PASOS), () => paraGuardar(formulario), () => notasDe(formulario)));
        const alcance = ref(isNueva ? TODO : NADA);
        /** Why the lines of the saved one cannot change and whether it can be annulled, as the server says. */
        const reglas = ref({ motivo_rubros: "", anulacion: null });
        const isListo = ref(false);
        const error = ref("");
        const isGuardando = ref(false);
        const isPidiendoAceptar = ref(false);
        /** Only the last request asked for is shown, whatever order they come in. */
        let turno = 0;

        const nota = computed(() => {
            const textos = {
                [TODO]: isNueva ? "" : "Puede cambiarla mientras no tenga CDP: haga clic en el paso que quiere corregir.",
                [PARTE]: `Puede cambiar la fecha, el objeto y las vigencias futuras. Lo demás ya no: ${reglas.value.motivo_rubros}`,
                [NADA]: `Solo consulta: ${formulario.guardada?.status === "N" ? "está anulada." : "no tiene permiso para editar."}`,
            };
            return error.value || (isListo.value ? textos[alcance.value] : "");
        });

        /** Shows a saved request; one that cannot be read leaves the page as it was. */
        async function abrir(numero, vigencia) {
            const mio = ++turno;
            const respuesta = await api.post("datos", { fiscal_year: vigencia, number: numero });
            if (mio !== turno) {
                return false;
            }
            if (!respuesta.status) {
                if (formulario.guardada) {
                    alert({ title: respuesta.msg, tone: "warning" });
                } else {
                    error.value = respuesta.msg;
                }
                return false;
            }
            reglas.value = respuesta;
            alcance.value = respuesta.puede_editar_rubros ? TODO : respuesta.puede_guardar ? PARTE : NADA;
            formulario.fechas = { minima: respuesta.fecha_minima ?? "", maxima: respuesta.fecha_maxima ?? "" };
            formulario.abrir(respuesta.solicitud);
            cambios.markSaved();
            pasos.openLast();
            isListo.value = true;
            document.title = `Solicitud de CDP ${respuesta.solicitud.number} · IDEAL 10`;
            return true;
        }

        const recargar = () => abrir(formulario.guardada.number, formulario.guardada.fiscalYear);

        async function irA(numero) {
            if (await cambios.canDiscard() && await abrir(numero, screen.vigencia)) {
                window.history.replaceState(null, "", api.urlOf(`ver/${numero}?vigencia=${screen.vigencia}`));
            }
        }

        /** From any step, it goes first to what is missing or to the review. */
        async function guardar() {
            const isPorPasos = alcance.value === TODO;
            if (isGuardando.value || !isListo.value || alcance.value === NADA) {
                return;
            }
            if (isPorPasos && !pasos.isLast) {
                pasos.goToLast();
            } else if (isPorPasos && pasos.showMissing()) {
                // The step says what it lacks.
            } else if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
            } else if (isPorPasos && porAceptar(formulario).length) {
                isPidiendoAceptar.value = true;
            } else if (await confirm(isNueva
                ? { title: "¿Guardar la solicitud?", message: `Se guardará por ${formatMoney(formulario.total)}. El número se asigna al guardar.`, confirmText: "Guardar" }
                : { title: "¿Guardar los cambios?", message: `Se actualizará la solicitud ${formulario.guardada.number}.`, confirmText: "Guardar" })) {
                enviar();
            }
        }

        async function enviar() {
            const isPorPasos = alcance.value === TODO;
            isGuardando.value = true;
            const respuesta = await api.post(isNueva ? "guardar" : "actualizar", formulario.paraServidor(isPorPasos));
            isGuardando.value = false;
            if (!respuesta.status) {
                await alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                if (isPorPasos) {
                    actualizarPaa(formulario);
                }
            } else if (isNueva) {
                await alert({ title: "Solicitud guardada", message: respuesta.msg, tone: "success" });
                cambios.leaveTo(api.urlOf(`ver/${respuesta.consecutivo}?vigencia=${respuesta.vigencia}`));
            } else {
                toast.success(respuesta.msg);
                recargar();
            }
        }

        /** Only a pending one without a CDP; if it cannot be, it says why. */
        async function anular() {
            const { posible, motivo } = reglas.value.anulacion;
            if (!posible) {
                alert({ title: "No se puede anular", message: motivo });
                return;
            }
            const { id, number } = formulario.guardada;
            const isConfirmada = await cambios.canDiscard()
                && await confirm({ title: `¿Anular la solicitud ${number}?`, message: "El saldo que reserva vuelve a quedar disponible, también en sus certificados.", tone: "danger", confirmText: "Anular" });
            if (!isConfirmada) {
                return;
            }
            const respuesta = await api.post("anular", { id });
            if (respuesta.status) {
                toast.success(respuesta.msg);
                recargar();
            } else {
                alert({ title: "No se anuló", message: respuesta.msg, tone: "danger" });
            }
        }

        async function exportarPdf() {
            if (!cambios.isDirty || await confirm({ title: "Hay cambios sin guardar", message: "El PDF muestra los datos guardados. Guarde primero si quiere imprimir los cambios.", confirmText: "Imprimir lo guardado" })) {
                imprimir(formulario.guardada);
            }
        }

        /** The ones of the toolbar; those of a saved request wait until there is one. */
        const acciones = { save: guardar, void: anular, pdf: exportarPdf };
        function hacer(accion) {
            if (accion === "back") {
                window.location.href = api.urlOf(`buscar?documento=${formulario.guardada?.number ?? ""}`);
            } else if (accion === "save" || formulario.guardada) {
                acciones[accion]();
            }
        }

        onMounted(async () => {
            const [catalogos] = await Promise.all([api.post("datos-iniciales"), isNueva ? null : abrir(screen.numero, screen.vigencia)]);
            if (!catalogos.status) {
                error.value = catalogos.msg;
                isListo.value = false;
                return;
            }
            formulario.catalogos = catalogos;
            if (isNueva) {
                formulario.fechas = { minima: catalogos.fecha_minima ?? "", maxima: "" };
                isListo.value = true;
                cambios.markSaved();
                await proponerCertificados(formulario, screen);
            }
        });

        return {
            TODO, PARTE, COMPONENTES, formulario, cambios, pasos, alcance, nota, error, isListo, isGuardando, isPidiendoAceptar, irA, guardar, enviar, hacer,
            puedeGuardar: can("save"),
            titulo: computed(() => `${isNueva ? "Crear" : alcance.value === NADA ? "Ver" : "Editar"} Solicitud de CDP`),
            estado: computed(() => ESTADOS[formulario.guardada?.status] ?? null),
            urlCdp: computed(() => urlDeCdp(formulario.guardada.cdp, formulario.guardada.fiscalYear)),
            ficha: computed(() => (formulario.guardada ? [
                { label: "Fecha", value: formulario.guardada.requestDate, format: "date" },
                { label: "Vence", value: formulario.guardada.expiryDate, format: "date" },
                { label: "Vigencia", value: formulario.guardada.fiscalYear },
                { label: "CDP", value: formulario.guardada.cdp ?? "Sin CDP", key: formulario.guardada.cdp ? "cdp" : "" },
                { label: "Valor", value: formulario.guardada.total, format: "money" },
            ] : [])),
            totales: computed(() => [
                { label: "Valor de la solicitud", value: formulario.total, format: "money", accent: true },
                { label: "Rubros", value: formulario.lineas.length },
                { label: "Vence", value: formulario.vence, format: "date" },
            ]),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" :dirty="cambios.isDirty" label="Solicitud" :number="formulario.guardada?.number ?? null" :previous="formulario.guardada?.previous ?? null"
                :next="formulario.guardada?.next ?? null" :status="estado" :data="ficha" :note="nota" :note-tone="error ? 'danger' : 'info'" @go="irA">
                <template #data-cdp><a class="ui-link" :href="urlCdp" target="_blank" rel="noopener" title="Abrir en otra pestaña el CDP hecho con esta solicitud">N.º {{ formulario.guardada.cdp }}</a></template>
                <ui-step-form v-if="isListo && alcance === TODO" :steps="pasos.steps" :current="pasos.current" :savable="puedeGuardar" :saving="isGuardando" :missing="pasos.missing"
                    :save-text="formulario.guardada ? 'Guardar cambios' : 'Guardar solicitud'" @go="pasos.goTo" @save="guardar">
                    <keep-alive :key="formulario.guardada?.id"><component :is="COMPONENTES[pasos.current]" :formulario="formulario" /></keep-alive>
                    <template #footer><ui-details :items="totales" /></template>
                </ui-step-form>
                <template v-else-if="isListo">
                    <ui-panel v-if="alcance === PARTE" title="Lo que puede cambiar">
                        <ui-form-grid>
                            <fecha-solicitud :formulario="formulario" />
                            <ui-textarea v-model="formulario.datos.purpose" class="ui-span-full" label="Objeto" required />
                        </ui-form-grid>
                        <vigencias-futuras editable :formulario="formulario" />
                    </ui-panel>
                    <ui-panel title="Datos de la solicitud">
                        <resumen-solicitud :formulario="formulario" />
                        <vigencias-futuras v-if="alcance !== PARTE" :formulario="formulario" />
                    </ui-panel>
                </template>
            </ui-form-page>
            <ventana-por-aceptar v-model="isPidiendoAceptar" :formulario="formulario" @aceptar="enviar" />
        </app-frame>`,
});
