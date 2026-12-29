/**
 * Formatos Exógena Tesorería > Certificate of income and withholdings (form
 * 220): the third parties of a saved run, the boxes of one and its PDF. Data:
 * app/Http/Controllers/Informes/Contabilidad/CertificadoExogenaController.php
 * (see docs/es/contabilidad/exogena-tesoreria.md).
 */
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { montar } from "./exogena_comun.js";

const certificado = document.querySelector("input[data-certificado]").value;
const urlBase = base_url + "/informes/contabilidad/exogena-tesoreria/" + certificado + "/";
const formatoDinero = new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" });

montar({
    mixins: [pantallaComun(urlBase)],
    data() {
        return {
            strExogena: "",
            strBuscar: "",
            arrTerceros: [],
            objCertificado: null,
            strDocumento: "",
        };
    },
    computed: {
        arrVisibles() {
            const buscado = this.strBuscar.trim().toLowerCase();
            if (buscado === "") {
                return this.arrTerceros;
            }
            return this.arrTerceros.filter((t) => t.nombre.toLowerCase().includes(buscado) || t.documento.toLowerCase().includes(buscado));
        },
        strAviso() {
            if (this.objCertificado) {
                return "Revise las casillas y exporte el PDF.";
            }
            return this.strExogena === "" ? "Escoja la exógena guardada." : "Abra un tercero con doble clic o Enter para ver su certificado.";
        },
        strVacio() {
            if (this.isLoading) {
                return "Cargando...";
            }
            if (this.strExogena === "") {
                return "Escoja la exógena para ver sus terceros.";
            }
            return this.arrTerceros.length ? "Ningún tercero coincide con lo buscado." : "La exógena no tiene terceros.";
        },
        strTotalIngresos() {
            const ingresos = this.objCertificado.tercero.columnas_ingresos;
            return ingresos.length ? `Total de ingresos brutos (Sume ${ingresos[0].renglon} a ${ingresos[ingresos.length - 1].renglon})` : "Total de ingresos brutos";
        },
    },
    methods: {
        dinero: (valor) => formatoDinero.format(Number(valor ?? 0)),

        async cargarTerceros() {
            this.objCertificado = null;
            this.arrTerceros = [];
            const exogena = this.strExogena;
            if (exogena === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("terceros", { exogena });
            this.isLoading = false;
            if (exogena !== this.strExogena) {
                return;
            }
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTerceros = objData.terceros;
        },

        async ver(tercero) {
            if (this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("datos", { exogena: this.strExogena, documento: tercero.documento });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strDocumento = tercero.documento;
            this.objCertificado = objData.certificado;
        },

        /** Of the open certificate, in another tab. */
        pdf() {
            if (!this.objCertificado) {
                this.alerta("Abra primero el certificado de un tercero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "pdf";
            Object.entries({ exogena: this.strExogena, documento: this.strDocumento }).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
