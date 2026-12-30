/**
 * Almacén > Plan anual de adquisiciones > Solicitudes and Aprobar solicitudes:
 * Ver (docs/es/almacen/solicitudes-paa.md). Who made the request changes it
 * until it is approved; the warehouse keeper approves it or gives it back, and
 * corrects the certificate it got.
 */
import { alert, confirm, formatDate, formatMoney, mountScreen, openDocument, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { DatosPaa } from "../PlanAdquisiciones/datos_paa.js";
import { errorDe, formularioDesdeServidor } from "../PlanAdquisiciones/paa.js";
import { CambiosPaa } from "./cambios_paa.js";
import { COLUMNAS_CODIGOS, CodigosSolicitud } from "./codigos_solicitud.js";
import { FormularioSolicitud } from "./formulario_solicitud.js";
import { SaldoPaa } from "./saldo_paa.js";
import { Solicitante } from "./solicitante.js";
import { api, empleadoDesdeServidor, estadoDe, mostrarRespuesta, urlDe, useSolicitud } from "./solicitud.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, editable: isEditable, puede_revisar: puedeRevisar } = page.screen;

mountScreen({
    components: { CambiosPaa, CodigosSolicitud, DatosPaa, FormularioSolicitud, SaldoPaa, Solicitante },
    setup() {
        const formulario = useSolicitud();
        const { datos, isCertificado } = formulario;
        /** The request as it is saved; null until it is read. */
        const solicitud = ref(null);
        const vecinos = ref({ previous: null, next: null });
        const diferencias = ref({ cambios: [], codigos_agregados: [], codigos_quitados: [] });
        const error = ref("");
        /** The certificate it got, if it was approved. */
        const certificado = ref(null);
        /** The entry as it was when the certificate was asked for. */
        const paaSolicitado = ref(null);
        /** What the keeper decides: the date of the certificate, the codes that enter the warehouse and what to correct. */
        const revision = reactive({ fecha: "", almacen: [], observacion: "" });
        const isSinObservacion = ref(false);
        const isOcupado = ref(false);
        const cambios = reactive(useUnsavedChanges(() => {
            if (isEditable) {
                return formulario.contenido();
            }
            return certificado.value ? [revision.fecha, [...revision.almacen].sort()] : [];
        }));

        const puedeResolver = computed(() => puedeRevisar && solicitud.value?.status === "P");
        const puedeCambiarCertificado = computed(() => puedeRevisar && certificado.value !== null && !certificado.value.annulled);
        const cambioPaa = computed(() => isCertificado.value && Object.values(diferencias.value).some((lista) => lista.length > 0));

        const nota = computed(() => {
            if (!solicitud.value) {
                return error.value;
            }
            const { status, remark, reviewer } = solicitud.value;
            if (status === "D") {
                return `Devuelta por ${reviewer}: ${remark}${isEditable ? " Corríjala y guárdela para enviarla de nuevo." : ""}`;
            }
            if (status === "P") {
                if (puedeRevisar) {
                    return isCertificado.value ? "Al aprobarla se expide el certificado con la fecha solicitada." : "Al aprobarla se modifica el PAA.";
                }
                return isEditable ? "Pendiente de aprobación: todavía puede cambiarla o anularla." : "Pendiente de aprobación.";
            }
            if (status === "N") {
                return "Anulada. Solo puede consultarla.";
            }
            return `Aprobada por ${reviewer}. ${puedeCambiarCertificado.value ? "Puede cambiar la fecha del certificado y los códigos que ingresan al almacén." : "Ya no se puede cambiar."}`;
        });

        const ficha = computed(() => {
            if (!solicitud.value) {
                return [];
            }
            const { year, type_name: tipo, created_at: creada, employee, requester } = solicitud.value;
            return [
                { label: "Vigencia", value: year },
                { label: "Tipo", value: tipo },
                { label: "Fecha", value: creada.slice(0, 10), format: "date" },
                ...(isEditable
                    ? [{ label: "PAA", value: datos.paa.number }]
                    : [{ label: "Solicita", value: employee?.name || "Sin registrar" }, { label: "Cargo", value: employee?.position_name || "—" }, { label: "Registró", value: requester }]),
            ];
        });

        /** Posts an action and, once done, opens the request again: a full load, so the toolbar has only the actions it takes. */
        async function ejecutar(ruta, enviado, titulo) {
            isOcupado.value = true;
            const isHecho = await mostrarRespuesta(await api.post(ruta, { id, ...enviado }), titulo);
            isOcupado.value = false;
            if (isHecho) {
                cambios.leaveTo(urlDe(id));
            }
        }

        async function guardarSolicitud() {
            if (!formulario.estaCompleta()) {
                return;
            }
            // A returned one may go back as it is, once what was missing was solved elsewhere.
            if (!cambios.isDirty && !cambioPaa.value && solicitud.value.status !== "D") {
                toast.info("No hay cambios para guardar.");
                return;
            }
            if (!await confirm({ title: `¿Guardar la solicitud ${solicitud.value.number}?`, message: "Queda pendiente de aprobación.", confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await formulario.enviar(id);
            isOcupado.value = false;
            if (respuesta) {
                cambios.leaveTo(urlDe(respuesta.id ?? id));
            }
        }

        async function guardarCertificado() {
            if (!revision.fecha) {
                alert({ title: "No se puede guardar todavía", message: "Falta la fecha del certificado.", tone: "warning" });
                return;
            }
            if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
                return;
            }
            if (await confirm({ title: `¿Guardar los cambios del certificado ${certificado.value.number}?`, message: "Salen en el PDF del certificado.", confirmText: "Guardar" })) {
                await ejecutar("cambiar-certificado", { date: revision.fecha, warehouse_codes: revision.almacen.join(" ") }, "Certificado guardado");
            }
        }

        async function guardar() {
            if (isEditable) {
                await guardarSolicitud();
            } else if (puedeCambiarCertificado.value) {
                await guardarCertificado();
            }
        }

        async function anular() {
            if (await confirm({ title: `¿Anular la solicitud ${solicitud.value.number}?`, message: "No se puede deshacer.", tone: "danger", confirmText: "Anular la solicitud" })) {
                await ejecutar("anular", {}, "Solicitud anulada");
            }
        }

        async function aprobar() {
            const { number, value, certificate_date: fecha } = solicitud.value;
            const efecto = isCertificado.value ? `Se expide el certificado por ${formatMoney(value)} con fecha ${formatDate(fecha)}.` : `Se modifica el PAA ${datos.paa.number}.`;
            if (await confirm({ title: `¿Aprobar la solicitud ${number}?`, message: efecto, confirmText: "Aprobar" })) {
                await ejecutar("aprobar", { warehouse_codes: revision.almacen.join(" ") }, "Solicitud aprobada");
            }
        }

        async function devolver() {
            isSinObservacion.value = !revision.observacion.trim();
            if (!isSinObservacion.value && await confirm({ title: `¿Devolver la solicitud ${solicitud.value.number}?`, message: "Quien la solicitó podrá corregirla y enviarla de nuevo.", tone: "warning", confirmText: "Devolver" })) {
                await ejecutar("devolver", { remark: revision.observacion }, "Solicitud devuelta");
            }
        }

        /** The PDF of the request prints what is saved. */
        function imprimirSolicitud() {
            if (cambios.isDirty) {
                alert({ title: "Hay cambios sin guardar", message: "Guarde los cambios antes de descargar la solicitud.", tone: "warning" });
            } else {
                openDocument(api.urlOf("pdf"), { id });
            }
        }

        const acciones = { save: guardar, void: anular, pdf: imprimirSolicitud, certificado: () => openDocument(api.urlOf("certificado"), { id }) };
        /** One action at a time, once the request is read. */
        const hacer = (accion) => (solicitud.value && !isOcupado.value ? accion() : null);

        async function irA(numero) {
            if (!await cambios.canDiscard()) {
                return;
            }
            const respuesta = await api.post("numero", { vigencia: solicitud.value.year, numero });
            if (respuesta.status) {
                cambios.leaveTo(urlDe(respuesta.id));
            } else {
                alert({ title: respuesta.msg, tone: "warning" });
            }
        }

        onMounted(async () => {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            const leida = respuesta.solicitud;
            const { paa, saldo, cambios: distintos, codigos_agregados, codigos_quitados } = respuesta;
            Object.assign(datos, { tipo: leida.type, empleado: leida.employee && empleadoDesdeServidor(leida.employee), paa, saldo });
            diferencias.value = { cambios: distintos, codigos_agregados, codigos_quitados };
            vecinos.value = respuesta.vecinos;
            if (isCertificado.value) {
                Object.assign(datos, { certificar: respuesta.codigos, certificado: { date: leida.certificate_date, value: Number(leida.value), complement: leida.complement } });
                certificado.value = respuesta.certificado;
                paaSolicitado.value = respuesta.paa_solicitado;
                Object.assign(revision, { fecha: certificado.value?.date ?? "", almacen: [...(certificado.value?.warehouse ?? [])] });
            } else {
                Object.assign(datos, { motivo: leida.reason, form: formularioDesdeServidor(respuesta.propuesta) });
            }
            if (isEditable) {
                formulario.cargarOpciones(respuesta);
            }
            cambios.markSaved();
            solicitud.value = leida;
        });

        const { empleados, catalogos, senalados } = formulario;
        return {
            COLUMNAS_CODIGOS, isEditable, datos, isCertificado, empleados, catalogos, senalados, solicitud, vecinos, diferencias, certificado, paaSolicitado, revision, isSinObservacion, isOcupado, cambios,
            puedeResolver, puedeCambiarCertificado, cambioPaa, nota, ficha, errorDe, irA,
            hacer: (accion) => hacer(acciones[accion]),
            resolver: { aprobar: () => hacer(aprobar), devolver: () => hacer(devolver) },
            titulo: computed(() => `${isEditable ? "Editar" : puedeResolver.value ? "Aprobar" : "Ver"} solicitud del PAA`),
            tonoNota: computed(() => (!solicitud.value || solicitud.value.status === "D" ? "danger" : "warning")),
            estado: computed(() => (solicitud.value ? estadoDe(solicitud.value) : null)),
            numero: computed(() => (solicitud.value ? Number(solicitud.value.number) : null)),
            /** What it still has to have available: nothing once it was answered. */
            valorPorCertificar: computed(() => (solicitud.value?.status === "P" ? Number(solicitud.value.value) : 0)),
            puedeMarcarAlmacen: computed(() => puedeResolver.value || puedeCambiarCertificado.value),
            codigosPedidos: computed(() => datos.certificar.map((code) => datos.paa.codes.find((codigo) => codigo.code === code) ?? { code, name: "" })),
            pedido: computed(() => (solicitud.value ? [
                { label: "Fecha solicitada", value: solicitud.value.certificate_date, format: "date" },
                { label: "Valor a certificar", value: solicitud.value.value, format: "money", accent: true },
                { label: "Información complementaria", value: solicitud.value.complement || "—", wide: true },
            ] : [])),
            modificacion: computed(() => (solicitud.value ? [{ label: "PAA", value: datos.paa.description, wide: true }, { label: "Motivo", value: solicitud.value.reason, wide: true }] : [])),
            expedido: computed(() => (certificado.value && solicitud.value ? [
                { key: "estado", label: "Estado" },
                ...(puedeCambiarCertificado.value ? [] : [{ label: "Fecha del certificado", value: certificado.value.date, format: "date" }]),
                { label: "Aprobó", value: `${solicitud.value.reviewer} · ${formatDate(solicitud.value.reviewed_at.slice(0, 10))}` },
            ] : [])),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="tasks" :dirty="cambios.isDirty" label="Solicitud" :number="numero" :previous="vecinos.previous" :next="vecinos.next" :status="estado" :data="ficha" :note="nota" :note-tone="tonoNota" @go="irA">
                <template v-if="solicitud && cambioPaa" #top>
                    <ui-panel title="El PAA cambió después de la solicitud">
                        <ui-alert tone="warning">El certificado sale con los datos del PAA al solicitarlo. Si debe llevar los actuales, {{ isEditable ? 'guarde la solicitud de nuevo' : 'quien la hizo debe guardarla de nuevo' }}.</ui-alert>
                        <cambios-paa :cambios="diferencias" antes="Al solicitar" despues="Actual" />
                    </ui-panel>
                </template>
                <template v-if="solicitud">
                    <ui-panel v-if="certificado" :title="'Certificado ' + certificado.number">
                        <ui-details :items="expedido"><template #estado><ui-status :tone="certificado.annulled ? 'danger' : 'success'" :label="certificado.annulled ? 'Anulado' : 'Expedido'" /></template></ui-details>
                        <ui-form-grid v-if="puedeCambiarCertificado" :columns="2">
                            <ui-date-input v-model="revision.fecha" label="Fecha del certificado" required :min="solicitud.year + '-01-01'" :max="solicitud.year + '-12-31'" />
                        </ui-form-grid>
                    </ui-panel>
                    <template v-if="isEditable">
                        <ui-panel :title="'PAA ' + datos.paa.number" :description="datos.paa.description">
                            <solicitante v-model="datos.empleado" :empleados="empleados" :error="errorDe(senalados, 'empleado')" />
                        </ui-panel>
                        <formulario-solicitud :datos="datos" :catalogos="catalogos" :faltantes="senalados" />
                    </template>
                    <template v-else-if="isCertificado">
                        <ui-panel title="Certificado solicitado">
                            <saldo-paa :saldo="datos.saldo" :valor="valorPorCertificar" />
                            <ui-details :items="pedido" />
                        </ui-panel>
                        <ui-panel v-if="paaSolicitado" :title="'PAA ' + datos.paa.number + ' al solicitar el certificado'"><datos-paa :paa="paaSolicitado" /></ui-panel>
                    </template>
                    <ui-panel v-else :title="'Lo que cambia del PAA ' + datos.paa.number">
                        <ui-details :items="modificacion" />
                        <cambios-paa :cambios="diferencias" antes="Antes" despues="Después" />
                    </ui-panel>
                    <ui-panel v-if="puedeResolver" title="Revisión">
                        <ui-textarea v-model="revision.observacion" label="Observación, si la devuelve" rows="2" :max="500" maxlength="500" placeholder="Qué debe corregir quien la solicitó" :error="isSinObservacion && !revision.observacion.trim() ? 'Escriba qué se debe corregir' : ''" />
                        <template #footer>
                            <ui-button icon="undo" label="Devolver para corregir" :disabled="isOcupado" @click="resolver.devolver" />
                            <ui-button variant="primary" icon="check" label="Aprobar" :loading="isOcupado" @click="resolver.aprobar" />
                        </template>
                    </ui-panel>
                </template>
                <template v-if="solicitud && (isEditable || isCertificado)" #aside>
                    <codigos-solicitud v-if="isEditable" :datos="datos" :faltantes="senalados" />
                    <ui-panel v-else title="Códigos UNSPSC que se certifican" :count="codigosPedidos.length" :description="puedeMarcarAlmacen ? 'Marque los códigos que ingresan al almacén.' : ''">
                        <ui-table :columns="COLUMNAS_CODIGOS" :rows="codigosPedidos" row-key="code" :selectable="puedeMarcarAlmacen" :selected="puedeMarcarAlmacen ? revision.almacen : []" @select="revision.almacen = $event">
                            <template #cell-name="{ row }">{{ row.name || 'No existe en el catálogo' }}<span v-if="!puedeMarcarAlmacen && revision.almacen.includes(row.code)" class="ui-secondary">Ingresa al almacén</span></template>
                        </ui-table>
                    </ui-panel>
                </template>
            </ui-form-page>
        </app-frame>`,
});
