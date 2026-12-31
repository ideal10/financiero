/** Contraloría > F01 AGR, administración central y regalías (docs/es/contabilidad/informes-contraloria.md). Solo Clasificar cuentas escribe. */
import { alert, confirm, mountScreen, page, toast } from "../../../stylebook/index.js";
import { InformeContable } from "../comun/informe.js";
import { COLUMNAS_BALANCE, api, conRotulo, entreFechas, isMayor } from "./comun/informe.js";

const { reactive, ref } = Vue;

const { entidad, puedeClasificar } = page.screen;

mountScreen({
    components: { InformeContable },
    setup() {
        const vista = ref("balance");
        /** 1: el TXT cambia el signo de los saldos de las clases 2, 3 y 4. */
        const fijos = reactive({ reglas: "1" });
        const isGuardando = ref(false);
        const fechas = entreFechas();

        return {
            vista, fijos, isGuardando, puedeClasificar,
            filtros: fechas.filtros,
            informe: {
                ...fechas,
                notas: {
                    inicial: "Escoja las fechas y pulse Generar. Suma la administración central y regalías.",
                    generado: "El TXT y el PDF salen con las fechas de este balance.",
                },
                entidad: [{ label: "Código de la entidad", value: entidad.codigo }, { label: "NIT", value: entidad.nit }, { label: "Entidad", value: entidad.nombre }],
                formatos: ["pdf", "txt"],
                isDisponible: (formato, { lineas }) => formato === "pdf" || lineas.length > 0,
                leer: ({ filas: lineas, totales, vigencia, periodo, guardadas }) => ({ lineas, totales: conRotulo(totales), vigencia, periodo, guardadas, clasificadas: [] }),
                detalle: ({ vigencia, periodo }) => [`Vigencia ${vigencia}, periodo ${periodo}`],
                negrita: isMayor,
                vistas: [
                    { clave: "balance", nombre: "Balance de prueba", columnas: () => COLUMNAS_BALANCE, filas: ({ lineas }) => lineas, totales: ({ totales }) => totales, vacio: "No hay cuentas con saldo o movimientos en las fechas." },
                    {
                        clave: "clasificadas", nombre: "Cuentas clasificadas", vacio: "",
                        columnas: () => [...COLUMNAS_BALANCE, { key: "corriente", label: "Clasificación", nowrap: true, fit: true }],
                        filas: ({ clasificadas }) => clasificadas,
                        totales: ({ totalesClasificadas }) => totalesClasificadas,
                        isVisible: ({ clasificadas }) => clasificadas.length > 0,
                    },
                ],
            },
            /** Guarda el balance como la carga de su vigencia y periodo. */
            async clasificar({ filtros, vigencia, periodo, guardadas }, actualizar) {
                const reemplaza = guardadas > 0 ? ` Reemplaza las ${guardadas} cuentas guardadas de ese periodo, aunque sean de otra fecha final.` : "";
                if (isGuardando.value || !await confirm({ title: "¿Guardar y clasificar las cuentas?", message: `Vigencia ${vigencia}, periodo ${periodo}.${reemplaza}`, tone: guardadas > 0 ? "warning" : "info", confirmText: "Clasificar cuentas" })) {
                    return;
                }
                isGuardando.value = true;
                const respuesta = await api.post("clasificar", filtros);
                isGuardando.value = false;
                if (!respuesta.status) {
                    alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                    return;
                }
                const { clasificadas, totales_clasificadas: totales } = respuesta;
                actualizar({ clasificadas, totalesClasificadas: conRotulo(totales), guardadas: clasificadas.length });
                vista.value = "clasificadas";
                toast.success(respuesta.msg);
            },
        };
    },
    template: `
        <informe-contable v-bind="informe" v-model:vista="vista" :fijos="fijos">
            <template #filtros="{ errores }">
                <period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                <ui-checkbox class="ui-span-auto" label="Signos CHIP en el TXT (clases 2, 3 y 4)" :model-value="fijos.reglas === '1'" @update:model-value="fijos.reglas = $event ? '1' : '0'" />
            </template>
            <template #acciones="{ reporte, actualizar }"><ui-button v-if="puedeClasificar && reporte.lineas.length" variant="primary" size="sm" icon="save" label="Clasificar cuentas" :loading="isGuardando" @click="clasificar(reporte, actualizar)" /></template>
        </informe-contable>`,
});
