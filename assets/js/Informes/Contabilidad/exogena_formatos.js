/**
 * Información Exógena > Configurar formatos: the columns of each format and
 * the accounts that add to them. Data:
 * app/Http/Controllers/Informes/Contabilidad/FormatosExogenaController.php
 * (see docs/es/contabilidad/informacion-exogena.md).
 */
import { exogenaComun, montar, urlExogena } from "./exogena_comun.js";

montar({
    mixins: [exogenaComun(urlExogena + "configurar-formatos/", "formato")],
    data() {
        return {
            intPestana: 1,
            strFormato: "",
            strNombre: "",
            arrFormatos: [],
            arrColumnas: [],
            arrCuentas: [],
            arrAnomaliasFormato: [],
        };
    },
    computed: {
        arrColumnasVisibles() {
            return this.arrColumnas.filter((columna) => columna.visible);
        },
        arrCalculadasVisibles() {
            return this.arrColumnasVisibles.filter((columna) => columna.calculated);
        },
        intAsignadas() {
            return this.arrCuentas.filter((cuenta) => cuenta.column > 0).length;
        },
        requisitos() {
            return [
                { nombre: "Formato", listo: this.strFormato !== "" },
                { nombre: "Al menos una columna calculada con una cuenta", listo: this.intAsignadas > 0 },
            ];
        },
    },
    methods: {
        valores() {
            return [
                this.strFormato,
                this.arrColumnasVisibles.map((columna) => [columna.id, Number(columna.limit)]),
                this.arrCuentas.map((cuenta) => [cuenta.concept, cuenta.account, cuenta.column]),
            ];
        },
        datos() {
            return {
                formato: this.strFormato,
                columnas: JSON.stringify(this.arrColumnasVisibles.map((columna) => ({ id: columna.id, valor: columna.limit }))),
                cuentas: JSON.stringify(this.arrCuentas.map((cuenta) => ({ concepto: cuenta.concept, cuenta: cuenta.account, columna: cuenta.column }))),
            };
        },
        llenar({ formatos, columnas, cuentas, anomalias, nombre }) {
            this.arrFormatos = formatos;
            this.arrColumnas = columnas.map((columna) => ({ ...columna, limit: String(columna.limit) }));
            this.arrCuentas = cuentas;
            this.arrAnomaliasFormato = anomalias;
            this.strNombre = nombre;
            this.strFormato = this.strId;
        },

        async traerCuentas() {
            this.arrCuentas = [];
            const formato = this.strFormato;
            if (formato === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("cuentas", { formato });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
            } else if (formato === this.strFormato) {
                this.arrCuentas = objData.cuentas;
            }
        },

        /** The accounts of a column that is no longer shown are left without one. */
        cambiarVisible(columna) {
            if (!columna.visible) {
                columna.limit = "0";
                this.arrCuentas.filter((cuenta) => cuenta.column === columna.id).forEach((cuenta) => (cuenta.column = 0));
            }
        },
    },
});
