/**
 * Almacén > Plan anual de adquisiciones: crear (tipo_pagina 1), ver (2),
 * which also edits and annuls an entry nothing uses yet, and buscar (3). The
 * data comes from
 * app/Http/Controllers/Almacen/Movimientos/PlanAdquisicionesController.php
 * and the rules are the server's (see docs/es/almacen/plan-adquisiciones.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { dmy, enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import Button from "../../Components/button.js";
const urlBase = base_url + "/almacen/movimientos/plan-adquisiciones/";

/** A stored amount as the money field shows it, with decimals only when it has them. */
const enCampo = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

const formularioVacio = () => ({
    registered_on: "", start_date: "", months: "", days: "", description: "", method: "", source: "", total: "", current_year: "",
    future_years: "No", future_status: "NA", responsible_name: "", responsible_position: "",
});

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            arrVigencias: [],
            arrModalidades: [],
            arrFuentes: [],
            arrEstados: [],

            // Crear y ver
            strVigencia: "",
            objForm: formularioVacio(),
            arrCodigos: [],
            strGuardado: "",
            blnModal: false,
            strBuscar: "",
            blnBuscando: false,
            arrProductos: [],

            // Ver
            isEditable: false,
            objPaa: null,
            objUso: { certificates: [] },
            objVecinos: { previous: null, next: null },
            strMotivo: "",
            strMotivoEdicion: "",
            strNumero: "",
            strError: "",

            // Buscar
            objBuscar: { vigencia: "", texto: "", modalidad: "", fuente: "", responsable: "", estado: "S" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            fltEstimado: 0,
            fltVigente: 0,
            intPagina: 1,
            intPaginas: 1,
        };
    },
    computed: {
        huellaFormulario() {
            return huella([this.strVigencia, this.objForm, this.arrCodigos.map((producto) => producto.code)]);
        },
        hayCambios() {
            const editando = this.intTipoPagina === 1 || (this.intTipoPagina === 2 && this.isEditable);
            return editando && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
        },
        /** What is still missing. The server checks it all again. */
        faltan() {
            const form = this.objForm;
            return Object.entries({
                "la vigencia": this.intTipoPagina === 1 && !this.strVigencia,
                "la fecha de creación": !form.registered_on,
                "la fecha de inicio": !form.start_date,
                "la duración": !Number(form.months) && !Number(form.days),
                "la modalidad": !form.method,
                "la fuente": !form.source,
                "la descripción": !form.description.trim(),
                "el valor total": !parseNumber(form.total),
                "el valor en la vigencia": !parseNumber(form.current_year),
                "el estado de las vigencias futuras": !form.future_status,
                "el responsable": !form.responsible_name.trim(),
                "un código UNSPSC": !this.arrCodigos.length,
            }).filter(([, falta]) => falta).map(([nombre]) => nombre);
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
        },
    },
    mounted() {
        this.intTipoPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intTipoPagina === 1) {
            this.getDatosIniciales();
        } else if (this.intTipoPagina === 2) {
            this.isEditable = this.$refs.isEditable.value === "1";
            this.getDatos(this.$refs.intId.value);
        } else if (this.intTipoPagina === 3) {
            this.getFiltros();
        }
    },
    methods: {
        dmy,
        enMiles,

        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch {
                return { status: false, msg: "No fue posible comunicarse con el servidor. Intente de nuevo." };
            }
        },
        alerta(texto) {
            return Swal.fire({ icon: "warning", title: "Atención", text: texto, confirmButtonText: "Aceptar" });
        },
        async confirmar(titulo, texto = "", si = "Sí") {
            const respuesta = await Swal.fire({ icon: "question", title: titulo, text: texto, showCancelButton: true, confirmButtonText: si, cancelButtonText: "Cancelar" });
            return respuesta.isConfirmed;
        },
        /** Opens a PDF or downloads a file in another tab. */
        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
            Object.entries(datos).forEach(([clave, valor]) => {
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
        /** A full load, so the toolbar shows only the actions that entry takes. */
        ver(id) {
            window.location.href = urlBase + "ver/" + id;
        },

        // Crear y ver

        cargarOpciones(objData) {
            this.arrModalidades = objData.modalidades;
            this.arrFuentes = objData.fuentes;
            this.arrEstados = objData.estados;
        },
        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.cargarOpciones(objData);
            this.arrVigencias = objData.vigencias;
            this.objForm.registered_on = objData.fecha;
            const actual = objData.fecha.slice(0, 4);
            this.strVigencia = objData.vigencias.includes(actual) ? actual : "";
            this.strGuardado = this.huellaFormulario;
        },
        async getDatos(id) {
            this.isLoading = true;
            const objData = await this.post("datos", { id });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const paa = objData.paa;
            this.isEditable = this.isEditable && objData.puede_cambiar;
            this.objVecinos = objData.vecinos;
            this.objUso = objData.uso;
            this.strMotivo = objData.motivo;
            this.strNumero = paa.number;
            this.arrCodigos = paa.codes;
            if (this.isEditable) {
                this.cargarOpciones(objData);
                Object.keys(this.objForm).forEach((campo) => { this.objForm[campo] = paa[campo]; });
                this.objForm.total = enCampo(paa.total);
                this.objForm.current_year = enCampo(paa.current_year);
                this.strGuardado = this.huellaFormulario;
            }
            this.objPaa = paa;
        },
        elegirFuturas(opcion) {
            if (this.objForm.future_years !== opcion) {
                this.objForm.future_years = opcion;
                this.objForm.future_status = opcion === "Si" ? "" : "NA";
            }
        },

        abrirProductos() {
            this.strBuscar = "";
            this.blnModal = true;
            this.getProductos();
            this.$nextTick(() => this.$refs.buscarModal.focus());
        },
        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.getProductos(), 300);
        },
        async getProductos() {
            const buscar = this.strBuscar;
            this.blnBuscando = true;
            const objData = await this.post("productos", { buscar });
            if (buscar !== this.strBuscar) {
                return; // A newer search is on its way.
            }
            this.blnBuscando = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrProductos = objData.data;
        },
        tieneCodigo(codigo) {
            return this.arrCodigos.some((producto) => producto.code === codigo);
        },
        agregarCodigo(producto) {
            if (!this.tieneCodigo(producto.code)) {
                this.arrCodigos.push(producto);
            }
        },

        async save() {
            const isEdicion = this.intTipoPagina === 2;
            if (this.isLoading || (isEdicion && (!this.objPaa || !this.isEditable))) {
                return;
            }
            if (this.faltan.length) {
                this.alerta(`Falta ${this.faltan.join(", ")}.`);
                return;
            }
            if (isEdicion && !this.hayCambios) {
                this.alerta("No hay cambios por guardar.");
                return;
            }
            if (isEdicion && !this.strMotivoEdicion.trim()) {
                await this.alerta("Escriba el motivo de la edición. Sin él no se pueden guardar los cambios.");
                this.$refs.motivoEdicion.focus();
                return;
            }
            if (await this.confirmar(isEdicion ? `¿Guardar los cambios del PAA ${this.objPaa.number}?` : `¿Crear el PAA en la vigencia ${this.strVigencia}?`, "", "Sí, guardar")) {
                await this.enviar(false);
            }
        },
        /** An entry the year already has is saved only when the user confirms it. */
        async enviar(aceptaRepetido) {
            this.isLoading = true;
            const objData = await this.post("guardar", {
                ...this.objForm,
                total: parseNumber(this.objForm.total),
                current_year: parseNumber(this.objForm.current_year),
                codes: this.arrCodigos.map((producto) => producto.code).join(" "),
                accepts_existing: aceptaRepetido ? 1 : 0,
                vigencia: this.strVigencia,
                id: this.objPaa?.id ?? 0,
                edit_reason: this.strMotivoEdicion,
            });
            this.isLoading = false;
            if (!objData.status) {
                if (!objData.repetido) {
                    this.alerta(objData.msg);
                } else if (await this.confirmar("Este PAA ya existe", `${objData.msg} Tiene la misma descripción y el mismo valor. ¿Guardarlo de todas formas?`, "Sí, guardar")) {
                    await this.enviar(true);
                }
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            this.ver(objData.id);
        },

        // Ver

        async irA() {
            const numero = this.strNumero.trim();
            this.strNumero = this.objPaa.number;
            if (!/^\d+$/.test(numero) || numero === this.objPaa.number) {
                return;
            }
            const objData = await this.post("numero", { vigencia: this.objPaa.year, numero });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.ver(objData.id);
        },
        async constancia() {
            if (!this.objPaa || (this.hayCambios && !(await this.confirmar("Hay cambios sin guardar", "La constancia sale con los datos guardados.", "Imprimir")))) {
                return;
            }
            this.enviarFormulario("constancia", { id: this.objPaa.id });
        },

        async anular() {
            const paa = this.objPaa;
            if (this.isLoading || !paa || !(await this.confirmar(`¿Anular el PAA ${paa.number}?`, "No se puede deshacer. Se podrá consultar entre los anulados.", "Sí, anular"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { id: paa.id });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        // Buscar

        async getFiltros() {
            const objData = await this.post("filtros");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrVigencias = objData.vigencias;
            this.arrModalidades = objData.modalidades;
            this.arrFuentes = objData.fuentes;
            this.objBuscar.vigencia = objData.vigencia;
            this.getBusqueda(1);
        },
        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.fltEstimado = objData.estimado;
            this.fltVigente = objData.vigente;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },
        exportar(metodo) {
            if (!this.intTotal) {
                this.alerta("No hay resultados para exportar.");
                return;
            }
            this.enviarFormulario(metodo, { ...this.objBuscar });
        },
        excel() {
            this.exportar("excel");
        },
        pdfListado() {
            this.exportar("pdf-listado");
        },
    },
};

const App = Vue.createApp(app);
/* viewFormatNumber() shows the number 0 as blank; here a zero is written. */
App.config.globalProperties.$formatNumber = (valor) => viewFormatNumber(Number(valor) || "0");
App.component("estado-formulario", EstadoFormulario);
App.component("app-button", Button);
App.mount("#myapp");
