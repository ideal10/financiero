/**
 * Parametrización > Nómina > Variables generales. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/GeneralesController.php. Reglas:
 * docs/es/gestion-humana/variables-generales.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { montarParametro } from "../parametro_comun.js";

const VALORES = ["uvt", "salario", "transporte", "base_transporte", "alimentacion", "base_alimentacion", "base_fondo", "tope_bonificacion", "bonificacion_menor", "bonificacion_mayor", "dias_recreacion"];

const TERCEROS = { arl: "ARL", icbf: "ICBF", sena: "SENA", inst: "Institutos técnicos", ccf: "Caja de compensación", esap: "ESAP" };

const pesos = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

/** El valor de cada campo que calcula la función. */
const porCampo = (campos, valor) => Object.fromEntries(campos.map((campo) => [campo, valor(campo)]));

montarParametro({
    modulo: "nomina",
    ruta: "generales",
    nombre: "las variables generales",
    filtros: {},
    vacio: () => ({
        vigencia: String(new Date().getFullYear() + 1),
        horas_mensuales: "",
        ...porCampo(VALORES, () => ""),
        ...porCampo(Object.keys(TERCEROS), () => ({ code: "", name: "" })),
    }),
    alAbrir: (registro) => ({ ...registro, vigencia: String(registro.vigencia), horas_mensuales: String(registro.horas_mensuales || ""), ...porCampo(VALORES, (campo) => pesos(registro[campo])) }),
    requisitos: (form) => [
        { nombre: "Vigencia de cuatro cifras", listo: /^20\d{2}$/.test(String(form.vigencia)) },
        { nombre: "UVT", listo: parseNumber(form.uvt) > 0 },
        { nombre: "Salario mínimo", listo: parseNumber(form.salario) > 0 },
        { nombre: "Horas mensuales", listo: Number(form.horas_mensuales) > 0 },
        ...Object.entries(TERCEROS).map(([campo, nombre]) => ({ nombre, listo: form[campo].code !== "" })),
    ],
    enviar: (form) => ({
        vigencia: form.vigencia,
        horas_mensuales: form.horas_mensuales,
        ...porCampo(VALORES, (campo) => parseNumber(form[campo])),
        ...porCampo(Object.keys(TERCEROS), (campo) => form[campo].code),
    }),
    componentes: { "norma-consulta": NormaConsulta, "selector-tercero": SelectorTercero },
    extra: {
        data: () => ({ urlTerceros: base_url + "/parametrizacion/nomina/generales/terceros" }),
        methods: {
            pesos,

            escribirEntero(evento, campo) {
                evento.target.value = evento.target.value.replace(/\D/g, "");
                this.objForm[campo] = evento.target.value;
                this.limpiarError(campo);
            },

            escribirValor(evento, campo) {
                this.objForm[campo] = enMiles(evento);
                this.limpiarError(campo);
            },

            elegirTercero({ document, name }, campo) {
                this.objForm[campo] = { code: document, name };
                this.limpiarError(campo);
            },
        },
    },
});
