/** Exógena Tesorería > Certificado de ingresos y retenciones (formulario 220): los terceros de una exógena guardada, las casillas de uno y su PDF (docs/es/contabilidad/exogena-tesoreria.md). */
import { alert, formatDate, matchesWords, mountScreen, openDocument, page, useRowBlocks, useToolbar } from "../../../stylebook/index.js";
import { cuantos } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { apiDe } from "./comun/api.js";

const { computed, ref, shallowRef } = Vue;

const { titulo, ruta, formato, exogenas, hoy } = page.screen;
const api = apiDe(ruta);

const COLUMNAS_TERCEROS = [{ key: "documento", label: "Documento", nowrap: true, fit: true }, { key: "nombre", label: "Nombre" }];
const columnasCasillas = (concepto) => [
    { key: "nombre", label: concepto },
    { key: "renglon", label: "Casilla", align: "center", fit: true },
    { key: "valor", label: "Valor", format: "money", fit: true },
];
const COLUMNAS_TRABAJADOR = [
    { key: "nombre", label: "Concepto de otros ingresos" },
    { key: "renglon1", label: "Valor recibido", align: "center", nowrap: true, fit: true },
    { key: "renglon2", label: "Valor retenido", align: "center", nowrap: true, fit: true },
];

const casillas = (columnas) => columnas.map(({ nombre, renglon, valor }, id) => ({ id, nombre, renglon, valor: Number(valor ?? 0) }));

const datosDe = ({ vigencia, retenedor, tercero }) => [
    { label: "5. NIT del retenedor", value: retenedor.nit },
    { label: "6. DV", value: retenedor.dv },
    { label: "11. Razón social", value: retenedor.razonsocial, wide: true },
    { label: "24. Tipo de documento", value: tercero.tipo_documento },
    { label: "25. Número de identificación", value: tercero.documento },
    { label: "26. Primer apellido", value: tercero.primer_apellido },
    { label: "27. Segundo apellido", value: tercero.segundo_apellido },
    { label: "28. Primer nombre", value: tercero.primer_nombre },
    { label: "29. Otros nombres", value: tercero.segundo_nombre },
    { label: "30. Periodo de la certificación", value: `${formatDate(`${vigencia}-01-01`)} a ${formatDate(`${vigencia}-12-31`)}` },
    { label: "32. Fecha de expedición", value: formatDate(hoy) },
    { label: "33. Lugar donde se practicó la retención", value: retenedor.razonsocial, wide: true },
    { label: "34. Cód. Dpto.", value: retenedor.depto },
    { label: "35. Cód. Municipio", value: retenedor.mnpio },
];

function totalDe({ columnas_ingresos: ingresos, renglon_ingreso: renglon, total_ingresos: total }) {
    const suma = ingresos.length ? ` (Sume ${ingresos[0].renglon} a ${ingresos.at(-1).renglon})` : "";
    return { nombre: `Total de ingresos brutos${suma}`, renglon, valor: Number(total ?? 0) };
}

/** Las partes del certificado, como las dibuja la pantalla. */
const leerCertificado = (certificado) => ({
    vigencia: certificado.vigencia,
    documento: certificado.tercero.documento,
    nombre: certificado.tercero.nombre,
    datos: datosDe(certificado),
    ingresos: casillas(certificado.tercero.columnas_ingresos),
    total: totalDe(certificado.tercero),
    aportes: casillas(certificado.tercero.columnas_aportes),
    renglonAporte: certificado.tercero.renglon_aporte,
    trabajador: certificado.empleado.map((dato, id) => ({ id, ...dato })),
});

mountScreen({
    setup() {
        const exogena = ref("");
        const texto = ref("");
        const terceros = shallowRef([]);
        const certificado = shallowRef(null);
        const isCargando = ref(false);
        const encontrados = computed(() => terceros.value.filter(({ documento, nombre }) => matchesWords(`${documento} ${nombre}`, texto.value)));
        const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => encontrados.value);
        useToolbar(() => ({ pdf: certificado.value !== null }));

        async function pedir(ruta, datos) {
            isCargando.value = true;
            const respuesta = await api.post(ruta, datos);
            isCargando.value = false;
            return respuesta;
        }

        return {
            COLUMNAS_TERCEROS, COLUMNAS_TRABAJADOR, columnasCasillas, titulo, formato, exogena, texto, certificado, isCargando, visibles, mostrarMas,
            exogenas: exogenas.map(({ id, vigencia, descripcion }) => ({ value: id, label: `${vigencia} - ${descripcion}` })),
            nota: computed(() => {
                if (certificado.value) {
                    return "Revise las casillas y exporte el PDF.";
                }
                return exogena.value === "" ? "Escoja la exógena guardada." : "Abra un tercero con doble clic o Enter para ver su certificado.";
            }),
            resumen: computed(() => (encontrados.value.length === terceros.value.length ? cuantos(terceros.value.length, "tercero", "terceros") : `${encontrados.value.length} de ${terceros.value.length} terceros`)),
            vacio: computed(() => {
                if (exogena.value === "") {
                    return "Escoja la exógena para ver sus terceros.";
                }
                return terceros.value.length ? "Ningún tercero coincide con lo buscado." : "La exógena no tiene terceros.";
            }),
            async elegir(id) {
                exogena.value = id ?? "";
                certificado.value = null;
                terceros.value = [];
                if (exogena.value === "") {
                    return;
                }
                const respuesta = await pedir("terceros", { exogena: id });
                if (id !== exogena.value) {
                    return;
                }
                if (respuesta.status) {
                    terceros.value = respuesta.terceros;
                } else {
                    alert({ title: respuesta.msg, tone: "danger" });
                }
            },
            async abrir({ documento }) {
                const elegida = exogena.value;
                const respuesta = await pedir("datos", { exogena: elegida, documento });
                if (elegida !== exogena.value) {
                    return;
                }
                if (respuesta.status) {
                    certificado.value = leerCertificado(respuesta.certificado);
                } else {
                    alert({ title: "No se abrió el certificado", message: respuesta.msg, tone: "danger" });
                }
            },
            pdf: () => openDocument(api.urlOf("pdf"), { exogena: exogena.value, documento: certificado.value.documento }),
        };
    },
    template: `
        <app-frame @action="pdf">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="receipt" />
                <ui-alert tone="warning" hint>{{ nota }}</ui-alert>
                <template v-if="certificado">
                    <div class="ui-page__results">
                        <h2 class="ui-page__title">{{ certificado.documento }} · {{ certificado.nombre }} · Año gravable {{ certificado.vigencia }}</h2>
                        <ui-button size="sm" icon="back" label="Cambiar tercero" @click="certificado = null" />
                    </div>
                    <div class="ui-page__body">
                        <div class="ui-page__column">
                            <ui-panel title="Certificado de ingresos y retenciones por rentas de trabajo y de pensiones" description="Formulario 220"><ui-details :items="certificado.datos" /></ui-panel>
                            <ui-panel title="Conceptos de los ingresos"><ui-table caption="Conceptos de los ingresos" :columns="columnasCasillas('Concepto de los ingresos')" :rows="certificado.ingresos" :totals="certificado.total" /></ui-panel>
                            <ui-panel title="Conceptos de los aportes">
                                <ui-table caption="Conceptos de los aportes" :columns="columnasCasillas('Concepto de los aportes')" :rows="certificado.aportes">
                                    <template #cell-nombre="{ row, value }"><strong v-if="row.renglon === certificado.renglonAporte">{{ value }}</strong><template v-else>{{ value }}</template></template>
                                </ui-table>
                            </ui-panel>
                            <ui-panel title="Datos a cargo del trabajador o pensionado" description="El PDF lleva además las casillas que diligencia el trabajador (bienes poseídos, deudas, dependiente económico) y la declaración de no obligado a declarar renta.">
                                <ui-table caption="Datos a cargo del trabajador o pensionado" :columns="COLUMNAS_TRABAJADOR" :rows="certificado.trabajador" />
                            </ui-panel>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <ui-filters :buttons="false">
                        <ui-combobox class="ui-span-3" :label="'Exógena ' + formato" required placeholder="Seleccione" :options="exogenas" :model-value="exogena" @update:model-value="elegir" />
                        <ui-input v-model="texto" class="ui-span-3" type="search" icon="search" label="Buscar tercero" placeholder="Documento o nombre" autocomplete="off" />
                    </ui-filters>
                    <div class="ui-page__results"><h2 class="ui-page__title">{{ resumen }}</h2></div>
                    <ui-table fill caption="Terceros" row-key="documento" :columns="COLUMNAS_TERCEROS" :rows="visibles" :loading="isCargando" :empty="vacio" openable open-text="Doble clic para ver su certificado" @open="abrir" @end="mostrarMas" />
                </template>
            </div>
        </app-frame>`,
});
