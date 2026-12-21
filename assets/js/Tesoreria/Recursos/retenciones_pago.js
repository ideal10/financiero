/**
 * Tesorería > Recursos > Retenciones Pagos: crear (tipo_pagina 1), ver (2),
 * buscar (3) and editar (4). The data comes from
 * app/Http/Controllers/Tesoreria/Recursos/RetencionesPagoController.php,
 * which reads and saves it through Modules\Tesoreria\RetencionPago (see
 * docs/es/tesoreria/retenciones-pago.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/tesoreria/recursos/retenciones-pagos/";

const vacio = () => ({ code: "", name: "" });
const lineaNueva = () => ({ causacion: "", ingreso: "", sgr: "", porcentaje: 100, destino: "", cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion: "" });

const app = {
    data() {
        return {
            isLoading: false,

            // Buscar: as the legacy screen, every withholding is listed and filtered as you type.
            objBuscar: { texto: "", estado: "" },
            arrData: [],
            isBuscado: false,
            isEscritura: false,

            // Ver
            objRetencion: null,
            objVecinos: { previous: null, next: null },
            strCodigoVer: "",
            strError: "",

            // Crear y editar
            isCargado: false,
            strGuardado: "",
            strCodigo: "",
            strNombre: "",
            strValor: 0,
            isTerceros: false,
            isIva: false,
            isNomina: false,
            arrConceptos: [],
            arrSecciones: [],
            objClasificadores: {},
            objLinea: lineaNueva(),
            arrLineas: [],
            destinos: { "": "Otros", N: "Nacional", D: "Departamental", M: "Municipal" },

            // Search window: cuenta, fuente or clasificadora.
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
        };
    },
    computed: {
        /**
         * Crear: the user entered something. Editar: the form differs from what
         * was loaded. The line being typed is not counted, only the lines added.
         */
        hayCambios() {
            if (!this.isCargado) {
                return false;
            }
            if (this.strCodigo) {
                return huella(this.valoresEditables()) !== this.strGuardado;
            }
            return this.strNombre.trim() !== "" || Number(this.strValor) !== 0 || this.isTerceros || this.isIva || this.isNomina || this.arrLineas.length > 0;
        },
        arrFiltrados() {
            const texto = this.objBuscar.texto.trim().toLowerCase();
            const estado = this.objBuscar.estado;
            return this.arrData.filter((fila) => {
                if ((estado === "S" && fila.status !== "S") || (estado === "N" && fila.status === "S")) {
                    return false;
                }
                return texto === "" || fila.name.toLowerCase().includes(texto) || fila.code.toLowerCase().includes(texto);
            });
        },
        totalPorcentaje() {
            return Math.round(this.arrLineas.reduce((suma, linea) => suma + Number(linea.porcentaje || 0), 0) * 1e6) / 1e6;
        },
        tituloModal() {
            if (this.strModal === "cuenta") {
                return "Buscar cuentas presupuestales";
            }
            if (this.strModal === "fuente") {
                return "Buscar fuentes";
            }
            return "Buscar " + (this.objClasificadores[this.objLinea.clasificador] ?? "");
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 1) {
            this.getDatosIniciales().then(() => (this.isCargado = true));
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda();
        } else if (pageType === 4) {
            this.cargarEdicion(this.$refs.strEditar.value);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return result.isConfirmed;
        },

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

        /** "code - name", the stored code when the catalog does not know it, nothing for an empty concept (-1). */
        etiqueta(nombrado, guardado) {
            if (nombrado.code !== "") {
                return nombrado.code + " - " + nombrado.name;
            }
            return guardado === "-1" ? "" : guardado;
        },

        // ---------- Buscar ----------

        async getBusqueda() {
            this.isLoading = true;
            const objData = await this.post("busqueda");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.isEscritura = objData.puede_escribir;
            this.isBuscado = true;
        },

        ver(codigo) {
            window.location.href = urlBase + "ver/" + codigo;
        },

        editar(codigo) {
            window.location.href = urlBase + "editar/" + codigo;
        },

        async cambiarEstado(fila, evento) {
            const estado = fila.status === "S" ? "N" : "S";
            if (!(await this.confirmar("¿Estás segur@ de cambiar el estado?", fila.code + " - " + fila.name))) {
                evento.target.checked = fila.status === "S";
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { codigo: fila.code, estado });
            this.isLoading = false;
            if (!objData.status) {
                evento.target.checked = fila.status === "S";
                this.alerta(objData.msg);
                return;
            }
            fila.status = estado;
            Swal.fire({ icon: "success", title: "Estado actualizado", confirmButtonText: "Continuar", timer: 1500 });
        },

        /** The Excel recomputes the filters on the server. */
        excel() {
            this.enviarFormulario("excel", this.objBuscar);
        },

        // ---------- Ver ----------

        async getDatos(codigo) {
            this.isLoading = true;
            const objData = await this.post("datos", { codigo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objRetencion = objData.retencion;
            this.objVecinos = objData.vecinos;
            this.strCodigoVer = objData.retencion.code;
        },

        irA(codigo) {
            const valor = String(codigo ?? "").trim();
            if (valor === "" || valor === this.objRetencion.code) {
                this.strCodigoVer = this.objRetencion.code;
                return;
            }
            window.location.href = urlBase + "ver/" + encodeURIComponent(valor);
        },

        pdf() {
            this.enviarFormulario("pdf", { codigo: this.objRetencion.code });
        },

        // ---------- Crear y editar ----------

        /** The values the user can change in the form, to compare with the loaded ones. */
        valoresEditables() {
            return {
                nombre: this.strNombre,
                valor: Number(this.strValor),
                terceros: this.isTerceros,
                iva: this.isIva,
                nomina: this.isNomina,
                lineas: this.arrLineas,
            };
        },

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return false;
            }
            this.arrConceptos = objData.conceptos;
            this.arrSecciones = objData.secciones;
            this.objClasificadores = objData.clasificadores;
            return true;
        },

        /** Editar loads the lines as the legacy screen did: a code the catalogs do not know comes empty. */
        async cargarEdicion(codigo) {
            if (!(await this.getDatosIniciales())) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("datos", { codigo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const retencion = objData.retencion;
            this.strCodigo = retencion.code;
            this.strNombre = retencion.name;
            this.strValor = retencion.value;
            this.isTerceros = retencion.third_parties;
            this.isIva = retencion.vat;
            this.isNomina = retencion.payroll;
            this.arrLineas = retencion.lines.map((linea) => ({
                causacion: linea.causation.code,
                ingreso: linea.income.code,
                sgr: linea.sgr.code,
                porcentaje: linea.percentage,
                destino: linea.destination,
                cuenta: { ...linea.account },
                clasificador: linea.classifier,
                clasificadora: { ...linea.classifier_account },
                fuente: { ...linea.source },
                seccion: linea.section.code,
            }));
            this.strGuardado = huella(this.valoresEditables());
            this.isCargado = true;
        },

        conceptosDe(tipo) {
            return this.arrConceptos.filter((concepto) => concepto.type === tipo);
        },

        nombreConcepto(codigo, tipo) {
            const concepto = this.arrConceptos.find((e) => e.type === tipo && e.code === codigo);
            return concepto ? `${concepto.code} - ${concepto.type} - ${concepto.name}` : "";
        },

        nombreSeccion(codigo) {
            const seccion = this.arrSecciones.find((e) => e.code === codigo);
            return seccion ? `${seccion.code} - ${seccion.name}` : codigo;
        },

        codigoNombre(item) {
            return item.code === "" ? "" : `${item.code} - ${item.name}`;
        },

        async abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            await this.buscarModal();
        },

        async buscarModal() {
            const metodo = { cuenta: "cuentas", fuente: "fuentes", clasificadora: "clasificadoras" }[this.strModal];
            this.isLoading = true;
            const objData = await this.post(metodo, { buscar: this.strBuscarModal, clasificador: this.objLinea.clasificador });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
        },

        async elegirModal(item) {
            if (this.strModal === "cuenta") {
                if (item.type === "A") {
                    this.alerta("Seleccione una cuenta de detalle.", "warning");
                    return;
                }
                await this.elegirCuenta(item.code);
            } else {
                this.objLinea[this.strModal] = { code: item.code, name: item.name };
            }
            this.strModal = "";
        },

        /** Picks the account and, when it has a classifier, asks for its classifier account. */
        async elegirCuenta(codigo) {
            this.isLoading = true;
            const objData = await this.post("cuenta", { codigo });
            this.isLoading = false;
            this.objLinea.clasificadora = vacio();
            if (!objData.status) {
                this.objLinea.cuenta = vacio();
                this.objLinea.clasificador = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objLinea.cuenta = { code: objData.cuenta.code, name: objData.cuenta.name };
            this.objLinea.clasificador = objData.clasificador;
        },

        async buscarCodigo(tipo) {
            const codigo = this.objLinea[tipo].code.trim();
            if (codigo === "") {
                this.objLinea[tipo] = vacio();
                if (tipo === "cuenta") {
                    this.objLinea.clasificador = "";
                    this.objLinea.clasificadora = vacio();
                }
                return;
            }
            if (tipo === "cuenta") {
                await this.elegirCuenta(codigo);
                return;
            }
            this.isLoading = true;
            const objData = await this.post(tipo === "fuente" ? "fuentes" : "clasificadoras", { codigo, clasificador: this.objLinea.clasificador });
            this.isLoading = false;
            if (!objData.status) {
                this.objLinea[tipo] = vacio();
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objLinea[tipo] = { ...(objData.fuente ?? objData.cuenta) };
        },

        /** The checks of the legacy Agregar button; a repeated line is refused whether or not the account has a classifier. */
        agregar() {
            const linea = this.objLinea;
            const porcentaje = Number(linea.porcentaje);
            if (linea.porcentaje === "" || Number.isNaN(porcentaje) || porcentaje < 0 || porcentaje > 100) {
                this.alerta("La división de la retención no puede ser mayor a 100 ni menor a 0.", "warning");
                return;
            }
            if (this.totalPorcentaje + porcentaje > 100) {
                this.alerta("La suma de porcentajes no debe ser mayor a 100", "warning");
                return;
            }
            if (!this.isTerceros) {
                if (linea.causacion === "" || linea.ingreso === "") {
                    this.alerta("Los conceptos contables de causación e ingresos son obligatorios.", "warning");
                    return;
                }
                if (linea.cuenta.code === "" || linea.fuente.code === "" || (linea.clasificador && linea.clasificadora.code === "")) {
                    this.alerta("Los campos con (*) son obligatorios.", "warning");
                    return;
                }
            } else if (linea.ingreso === "") {
                this.alerta("El concepto de ingreso es obligatorio.", "warning");
                return;
            }
            const nueva = this.isTerceros
                ? { ...linea, cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion: "" }
                : { ...linea, cuenta: { ...linea.cuenta }, clasificadora: { ...linea.clasificadora }, fuente: { ...linea.fuente } };
            const clave = (e) => [e.causacion, e.ingreso, e.sgr, e.cuenta.code, e.destino, e.clasificadora.code, e.fuente.code, e.seccion].join("|");
            if (this.arrLineas.some((e) => clave(e) === clave(nueva))) {
                this.alerta("Este detalle ya fue agregado, debe tener al menos un dato distinto.", "warning");
                return;
            }
            nueva.porcentaje = porcentaje;
            this.arrLineas.push(nueva);
        },

        /** Asks first and saves only on yes (the legacy screen saved before asking). */
        async save() {
            if (this.strNombre.trim() === "" || this.strValor === "" || Number(this.strValor) < 0) {
                this.alerta("Los campos con (*) son obligatorios.", "warning");
                return;
            }
            if (!this.arrLineas.length) {
                this.alerta("Debe agregar al menos un detalle.", "warning");
                return;
            }
            if (!this.isTerceros && this.arrLineas.some((linea) => linea.cuenta.code === "")) {
                this.alerta("El detalle debe tener cuentas presupuestales.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de guardar?"))) {
                return;
            }
            const datos = {
                nombre: this.strNombre,
                retencion: this.strValor,
                terceros: this.isTerceros ? 1 : 0,
                iva: this.isIva ? 1 : 0,
                nomina: this.isNomina ? 1 : 0,
                detalles: JSON.stringify(this.arrLineas.map((linea) => ({
                    causacion: linea.causacion,
                    ingreso: linea.ingreso,
                    sgr: linea.sgr,
                    porcentaje: linea.porcentaje,
                    destino: linea.destino,
                    cuenta: linea.cuenta.code,
                    clasificadora: linea.clasificadora.code,
                    fuente: linea.fuente.code,
                    seccion: linea.seccion,
                }))),
            };
            if (this.strCodigo) {
                datos.codigo = this.strCodigo;
            }
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", datos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.codigo;
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
