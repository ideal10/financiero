/** Gestión Humana > Procesos > Nómina > Aprobar liquidación: Ver. No se edita: se anula y se aprueba otra vez. */
import { alert, confirm, mountScreen, openDocument, page, toast, useToolbar } from "../../../../stylebook/index.js";
import { mesTexto, sumar } from "../Preliquidacion/preliquidacion.js";
import { AfectacionContable, ESTADOS, api } from "./aprobacion.js";

const { computed, onMounted, ref } = Vue;

const { id, titulo } = page.screen;

const COLUMNAS_RUBROS = [
    { key: "rubro", label: "Rubro" },
    { key: "nombre", label: "Nombre" },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
];

const NOTAS = {
    pendiente: "Tesorería puede hacer el egreso. Hasta entonces se puede anular.",
    anulada: "Está anulada, con su comprobante: se ve como se guardó.",
};

mountScreen({
    components: { AfectacionContable },
    setup() {
        const aprobacion = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const vista = ref("contable");
        useToolbar(() => ({ anular: aprobacion.value?.estado === "pendiente" }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.aprobacion) {
                error.value = respuesta.msg ?? "La aprobación no existe.";
                return;
            }
            aprobacion.value = respuesta.aprobacion;
            vecinos.value = respuesta.vecinos;
        }

        async function anular() {
            const { liquidacion } = aprobacion.value;
            if (!await confirm({ title: `¿Anular la aprobación ${id}?`, message: `Se anula también su comprobante. La liquidación ${liquidacion} se puede volver a aprobar cuando todas sus aprobaciones estén anuladas.`, tone: "warning", confirmText: "Anular" })) {
                return;
            }
            const respuesta = await api.post("anular", { id });
            if (respuesta.status) {
                await cargar();
                toast.success(respuesta.msg);
            } else {
                alert({ title: "No se anuló", message: respuesta.msg, tone: "danger" });
            }
        }

        onMounted(cargar);

        const acciones = { anular, pdf: () => openDocument(api.urlOf("pdf"), { id }) };
        const conAprobacion = (armar, vacio) => computed(() => (aprobacion.value ? armar(aprobacion.value) : vacio));

        return {
            aprobacion, vecinos, error, vista, id, titulo, COLUMNAS_RUBROS,
            VISTAS: [{ value: "contable", label: "Afectación contable" }, { value: "presupuesto", label: "Afectación presupuestal" }],
            hacer: (accion) => acciones[accion]?.(),
            irA: (numero) => { window.location.href = api.urlOf(`ver/${numero}`); },
            estado: conAprobacion((una) => ESTADOS[una.estado], null),
            nota: computed(() => error.value || (aprobacion.value ? NOTAS[aprobacion.value.estado] ?? `Ya tiene el egreso ${aprobacion.value.egreso}: no se puede anular.` : "")),
            tarjeta: conAprobacion((una) => [
                { label: "Mes de la nómina", value: mesTexto(una.mes) },
                { label: "Fecha", value: una.fecha, format: "date" },
                { label: "Liquidación", value: una.liquidacion },
                { label: "Neto a pagar", value: una.neto, format: "money" },
            ], []),
            datos: conAprobacion((una) => [
                { label: "Tercero", value: `${una.tercero} - ${una.nombre}`, wide: true },
                { label: "Liquidación", value: `${una.liquidacion} - ${una.liquidacion_descripcion}`, wide: true },
                { label: "Qué se paga", value: una.planilla ? "Planilla de aportes" : "Pago de empleados" },
                { label: "Solicitud de CDP", value: una.solicitud },
                { label: "CDP", value: una.cdp },
                { label: "RP", value: una.rp },
                { label: "Egreso", value: una.egreso ?? (una.estado === "anulada" ? "No tiene" : "Pendiente") },
            ], []),
            rubros: conAprobacion((una) => una.presupuesto.map((linea, indice) => ({ id: indice, ...linea })), []),
            totalRubros: conAprobacion((una) => sumar(una.presupuesto, ({ valor }) => valor), 0),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="check" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="aprobacion">
                    <ui-panel title="Datos"><ui-details :items="datos" /></ui-panel>
                    <ui-panel title="Cómo quedó">
                        <ui-segmented v-model="vista" :options="VISTAS" aria-label="Qué ver" />
                        <afectacion-contable v-if="vista === 'contable'" :lineas="aprobacion.contabilidad" />
                        <ui-table v-else caption="Afectación presupuestal" :columns="COLUMNAS_RUBROS" :rows="rubros" :totals="rubros.length ? { rubro: 'Total', valor: totalRubros } : null" empty="El RP no tiene rubros." />
                    </ui-panel>
                </template>
            </ui-form-page>
        </app-frame>`,
});
