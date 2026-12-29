/**
 * Exógena Tesorería > formatos 1001, 1001 parafiscal, 1009 y 2276: buscar,
 * crear (generar y guardar) y ver (cambiar códigos). The format comes from the
 * page. Data:
 * app/Http/Controllers/Informes/Contabilidad/FormatosTesoreriaController.php
 * (see docs/es/contabilidad/exogena-tesoreria-formatos.md).
 */
import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { exogenaComun, montar } from "./exogena_comun.js";

const urlFormato = base_url + "/informes/contabilidad/exogena-tesoreria/" + document.getElementById("formato").value + "/";

const ESTADOS = { S: ["Activo", "badge-success"], N: ["Anulado", "badge-danger"], P: ["Pagado", "badge-success"] };

montar({
    mixins: [exogenaComun(urlFormato)],
    data() {
        return {
            objForm: { fecha: "", vigencia: "", descripcion: "" },
            arrVigencias: [],
            arrCodigos: [],
            arrFilas: [],
            arrConceptos: [],
            strHuella: "",
            strGenerada: "",
        };
    },
    computed: {
        requisitos() {
            return [
                { nombre: "Fecha", listo: this.objForm.fecha !== "" },
                { nombre: "Concepto", listo: this.objForm.descripcion.trim() !== "" },
                { nombre: "Vigencia", listo: this.objForm.vigencia !== "" },
                { nombre: "Generar las líneas", listo: Boolean(this.strId) || (this.strGenerada !== "" && this.strGenerada === this.objForm.vigencia) },
            ];
        },
        objTotales() {
            const total = (campo) => this.arrFilas.reduce((suma, fila) => suma + Number(fila[campo]), 0);
            return { valor: total("valor"), retefte: total("retefte"), reteiva: total("reteiva") };
        },
        strVacio() {
            if (this.isLoading) {
                return "Generando…";
            }
            return this.strId || this.strGenerada ? "El documento no tiene líneas." : "Escoja la vigencia y genere las líneas.";
        },
    },
    watch: {
        /** Lines of another year must not be saved under this one. */
        "objForm.vigencia"(vigencia) {
            if (!this.strId && this.strGenerada !== "" && vigencia !== this.strGenerada) {
                this.ponerLineas([], "");
                this.strGenerada = "";
            }
        },
    },
    methods: {
        dinero: formatNumber,
        estadoNombre: (estado) => ESTADOS[estado]?.[0] ?? estado,
        estadoClase: (estado) => ESTADOS[estado]?.[1] ?? "badge-warning",

        valores() {
            return [this.objForm.fecha, this.objForm.vigencia, this.objForm.descripcion, ...this.arrConceptos];
        },
        datos() {
            return { ...this.objForm, huella: this.strHuella, conceptos: JSON.stringify(this.arrConceptos) };
        },
        llenar({ documento, vigencias, codigos, filas, huella: strHuella }) {
            this.arrCodigos = codigos;
            if (documento) {
                this.objRegistro = documento;
                this.ponerLineas(filas, strHuella);
                return;
            }
            this.arrVigencias = vigencias;
            this.objForm.fecha = this.$refs.hoy.value;
        },
        ponerLineas(filas, strHuella) {
            this.arrFilas = filas;
            this.arrConceptos = filas.map((fila) => fila.concepto);
            this.strHuella = strHuella;
        },
        async generar() {
            if (this.isLoading) {
                return;
            }
            if (this.objForm.vigencia === "") {
                this.alerta("Escoja la vigencia.", "warning");
                return;
            }
            const vigencia = this.objForm.vigencia;
            this.isLoading = true;
            const objData = await this.post("generar", { vigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.ponerLineas(objData.filas, objData.huella);
            this.strGenerada = vigencia;
        },

        /** As the shared one, but the notice of lines left out waits to be read. */
        async save() {
            if (this.isLoading || !this.isCargado || !(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(this.strId ? "actualizar" : "guardar", { id: this.strId, ...this.datos() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar" });
            this.strGuardado = huella(this.valores());
            permitirSalida();
            this.abrir(objData.id);
        },

        pdf() {
            if (this.strId) {
                this.enviarFormulario("pdf", { id: this.strId });
            } else if (this.hayLineas()) {
                this.enviarFormulario("pdf", { vigencia: this.strGenerada, fecha: this.objForm.fecha.split("-").reverse().join("/") });
            }
        },
        csv() {
            if (this.hayLineas()) {
                this.enviarFormulario("csv", { vigencia: this.strGenerada });
            }
        },
        excel() {
            this.enviarFormulario("excel", { id: this.strId });
        },
        exportarListado() {
            this.enviarFormulario("listado-csv", { texto: this.strTexto });
        },
        hayLineas() {
            if (this.strGenerada === "" || !this.arrFilas.length) {
                this.alerta("Genere las líneas antes de exportar.", "warning");
                return false;
            }
            return true;
        },
    },
});
