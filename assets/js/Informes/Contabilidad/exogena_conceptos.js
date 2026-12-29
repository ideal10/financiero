/**
 * Información Exógena > Configurar conceptos: the accounts of each concept.
 * Data: app/Http/Controllers/Informes/Contabilidad/ConceptosExogenaController.php
 * (see docs/es/contabilidad/informacion-exogena.md).
 */
import { exogenaComun, montar, urlExogena } from "./exogena_comun.js";

/** How many accounts the window draws at once. */
const MAXIMO_CUENTAS = 200;
const plano = (texto) =>
    texto
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "");

montar({
    mixins: [exogenaComun(urlExogena + "configurar-conceptos/")],
    data() {
        return {
            arrFormatos: [],
            arrConceptos: [],
            arrCatalogoCuentas: [],
            arrTipos: [],
            objForm: { formato: "", codigo: "", cuentas: [] },
            isModalCuentas: false,
            strBuscarCuenta: "",
        };
    },
    computed: {
        arrConceptosFormato() {
            return this.arrConceptos.filter((concepto) => concepto.format === this.objForm.formato);
        },
        arrCuentasFiltradas() {
            const texto = plano(this.strBuscarCuenta.trim());
            return this.arrCatalogoCuentas.filter((cuenta) => cuenta.code.startsWith(texto) || plano(cuenta.name).includes(texto));
        },
        arrCuentasVisibles() {
            return this.arrCuentasFiltradas.slice(0, MAXIMO_CUENTAS);
        },
        requisitos() {
            const { formato, codigo, cuentas } = this.objForm;
            return [
                { nombre: "Formato", listo: formato !== "" },
                { nombre: "Concepto", listo: codigo !== "" },
                { nombre: "Al menos una cuenta", listo: cuentas.length > 0 },
                { nombre: "El valor que toma cada cuenta", listo: cuentas.length > 0 && cuentas.every((linea) => linea.tipo > 0) },
            ];
        },
    },
    methods: {
        valores() {
            const { formato, codigo, cuentas } = this.objForm;
            return [formato, codigo, cuentas.map((linea) => [linea.cuenta, linea.tipo])];
        },
        datos() {
            const { formato, codigo, cuentas } = this.objForm;
            return { formato, codigo, cuentas: JSON.stringify(cuentas.map(({ cuenta, tipo }) => ({ cuenta, tipo }))) };
        },
        llenar({ formatos, conceptos, cuentas, tipos, registro }) {
            this.arrFormatos = formatos;
            this.arrConceptos = conceptos;
            this.arrCatalogoCuentas = cuentas;
            this.arrTipos = tipos;
            if (registro) {
                this.objRegistro = registro;
                this.strCodigo = [registro.format, registro.concept].filter(Boolean).join("-");
                this.objForm = {
                    formato: registro.format,
                    codigo: registro.concept,
                    cuentas: registro.accounts.map((cuenta) => ({ cuenta: cuenta.account, nombre: cuenta.name, tipo: cuenta.type })),
                };
            }
        },

        abrirCuentas() {
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta.focus());
        },
        estaAgregada(codigo) {
            return this.objForm.cuentas.some((linea) => linea.cuenta === codigo);
        },
        /** A new one takes the debits, the first option, as in the legacy screen. */
        agregarCuenta(cuenta) {
            if (!this.estaAgregada(cuenta.code)) {
                this.objForm.cuentas.push({ cuenta: cuenta.code, nombre: cuenta.name, tipo: this.arrTipos[0].code });
            }
        },
    },
});
