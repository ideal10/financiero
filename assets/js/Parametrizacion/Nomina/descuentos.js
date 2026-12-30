/**
 * Parametrización > Nómina > Variables de descuentos. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/DescuentosController.php. Reglas:
 * docs/es/gestion-humana/variables-descuentos.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { vacio, ventanaCuentasContables } from "../cuentas_contables.js";
import { montarParametro } from "../parametro_comun.js";

montarParametro({
    modulo: "nomina",
    ruta: "descuentos",
    nombre: "la variable",
    filtros: { estado: "" },
    vacio: () => ({ nombre: "", clase: "", tercero: vacio(), cuentas: [{ fecha: "", cuenta: vacio(), naturaleza: "C" }] }),
    requisitos: (form) => [
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Clase", listo: form.clase !== "" },
        { nombre: "Tercero al que se le paga", listo: form.tercero.code !== "" },
        { nombre: "Cuenta contable de cada fila", listo: form.cuentas.every((linea) => linea.cuenta.code !== "") },
        { nombre: "Al menos una cuenta crédito", listo: form.cuentas.some((linea) => linea.naturaleza === "C") },
    ],
    enviar: (form) => ({
        nombre: form.nombre,
        clase: form.clase,
        beneficiario: form.tercero.code,
        cuentas: JSON.stringify(form.cuentas.map((linea) => ({ ...linea, cuenta: linea.cuenta.code }))),
    }),
    componentes: { "norma-consulta": NormaConsulta, "selector-tercero": SelectorTercero },
    extra: {
        data: () => ({
            ...ventanaCuentasContables.data(),
            urlTerceros: base_url + "/parametrizacion/nomina/descuentos/terceros",
            /** La fila a la que va la cuenta que se escoja en la ventana. */
            intLinea: 0,
            /** ClaseDescuento: de ella depende el límite. */
            CLASES: { L: "Libranza", E: "Embargo", O: "Otro" },
        }),
        computed: {
            intCreditos() {
                return this.objForm.cuentas.filter((linea) => linea.naturaleza === "C").length;
            },
        },
        methods: {
            ...ventanaCuentasContables.methods,

            elegirTercero({ document, name }) {
                this.objForm.tercero = { code: document, name };
                this.limpiarError("beneficiario");
            },

            agregarCuenta() {
                this.objForm.cuentas.push({ fecha: "", cuenta: vacio(), naturaleza: "C" });
            },

            quitarCuenta(indice) {
                this.objForm.cuentas.splice(indice, 1);
                this.limpiarError("cuentas");
            },

            escogerCuenta(indice) {
                this.intLinea = indice;
                this.objCuenta = this.objForm.cuentas[indice].cuenta;
                this.abrirCuentas();
            },

            /** Reemplaza el de la ventana: la cuenta va a su fila. */
            elegirCuenta({ code, name }) {
                this.objForm.cuentas[this.intLinea].cuenta = { code, name };
                this.isModalCuentas = false;
                this.limpiarError("cuentas");
            },
        },
    },
});
