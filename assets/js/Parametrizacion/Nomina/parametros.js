/**
 * Parametrización > Nómina > Parámetros de nómina. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/ParametrosController.php. Reglas:
 * docs/es/gestion-humana/parametros-nomina.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { montarParametro } from "../parametro_comun.js";
import { conElGuardado } from "./opciones_nomina.js";

/** Listas cuyo nombre ya dice todo: el código es interno. */
const SIN_CODIGO = ["horas", "retenciones"];

montarParametro({
    modulo: "nomina",
    ruta: "parametros",
    nombre: "los parámetros",
    filtros: {},
    vacio: () => ({}),
    requisitos: (form) => [
        { nombre: "Sueldo", listo: form.sueldo !== "" },
        { nombre: "Horas mensuales", listo: form.horas !== "" },
    ],
    enviar: (form) => ({ ...form, aprueba: form.aprueba.code }),
    componentes: { "norma-consulta": NormaConsulta, "selector-tercero": SelectorTercero },
    extra: {
        data: () => ({ urlTerceros: base_url + "/parametrizacion/nomina/parametros/terceros" }),
        methods: {
            opcionesDe(lista, codigo) {
                return conElGuardado(this.objOpciones.listas?.[lista], codigo);
            },

            textoDe(lista, opcion) {
                return SIN_CODIGO.includes(lista) ? opcion.nombre : `${opcion.codigo} - ${opcion.nombre}`;
            },

            escogido(lista, codigo) {
                const opcion = this.opcionesDe(lista, codigo).find((una) => una.codigo === codigo);

                return opcion ? this.textoDe(lista, opcion) : "Ninguno";
            },

            elegirTercero({ document, name }) {
                this.objForm.aprueba = { code: document, name };
                this.limpiarError("aprueba");
            },

            quitarTercero() {
                this.objForm.aprueba = { code: "", name: "" };
                this.limpiarError("aprueba");
            },
        },
    },
});
