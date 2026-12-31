/** Contraloría > Anexo 6, balance de prueba (docs/es/contabilidad/informes-contraloria.md). */
import { mountScreen, page } from "../../../stylebook/index.js";
import { CampoCuenta } from "../../../Contabilidad/Reportes/comun/campo_codigo.js";
import { URL_REPORTES, pedidos } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { InformeContable, tabla } from "../comun/informe.js";
import { COLUMNAS_BALANCE, RUTA, api, conRotulo, isMayor } from "./comun/informe.js";

const { reactive } = Vue;

const { vigencias, periodos } = page.screen;

mountScreen({
    components: { CampoCuenta, InformeContable },
    setup() {
        const filtros = reactive(Object.fromEntries(["vigencia", "periodo", "cuenta1", "cuenta2"].map((clave) => [clave, pedidos.get(clave) ?? ""])));

        return {
            api, filtros,
            vigencias: vigencias.map(String),
            periodos: periodos.map(({ id, name }) => ({ value: String(id), label: name })),
            informe: {
                api, base: RUTA, filtros,
                obligatorios: { vigencia: "Escoja la vigencia", periodo: "Escoja el periodo" },
                pendiente: "Escoja la vigencia y el periodo, y genere el balance.",
                notas: {
                    inicial: "Escoja la vigencia y el periodo. Sin cuentas, salen todas.",
                    generado: "Doble clic en una cuenta para abrir su auxiliar con el mismo periodo.",
                },
                formatos: ["pdf", "excel"],
                leer: ({ filas: lineas, totales, desde: fecha, hasta: fecha2 }) => ({ lineas, totales: conRotulo(totales), fecha, fecha2 }),
                vistas: tabla(COLUMNAS_BALANCE, "No hay cuentas con saldo o movimientos en el periodo."),
                negrita: isMayor,
                textoAbrir: "Doble clic para abrir el auxiliar de la cuenta",
                abrir({ codigo: cuenta }, { fecha, fecha2 }) {
                    window.open(`${URL_REPORTES}/auxiliar-cuenta?${new URLSearchParams({ cuenta, fecha, fecha2, cierre: "0", sin_reversion: "0" })}`, "_blank");
                },
            },
        };
    },
    template: `
        <informe-contable v-bind="informe">
            <template #filtros="{ errores }">
                <ui-select v-model="filtros.vigencia" label="Vigencia" required placeholder="Seleccione" :options="vigencias" :error="errores.vigencia" />
                <ui-select v-model="filtros.periodo" label="Periodo" required placeholder="Seleccione" :options="periodos" :error="errores.periodo" />
                <campo-cuenta v-model="filtros.cuenta1" :api="api" label="Cuenta inicial" />
                <campo-cuenta v-model="filtros.cuenta2" :api="api" label="Cuenta final" />
            </template>
        </informe-contable>`,
});
