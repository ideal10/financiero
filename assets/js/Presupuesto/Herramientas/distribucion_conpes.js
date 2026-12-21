/**
 * Presupuesto > Herramientas > Distribución CONPES: crear (tipo_pagina 1),
 * ver (2), que también edita y anula un documento activo, y buscar (3). Los
 * datos vienen de app/Http/Controllers/Presupuesto/Herramientas/DistribucionConpesController.php,
 * que los lee y guarda con Modules\Presupuesto\DistribucionConpes como lo
 * hacían las páginas ccp-*distribucionconpes.php (ver
 * docs/es/presupuesto/distribucion-conpes.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/herramientas/distribucion-conpes/";

/** Dos decimales y comas de miles, como number_format(). */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Un número escrito con comas de miles. */
const parseNumber = (texto) => {
    const valor = Number(String(texto ?? "").replace(/,/g, "").trim());
    return Number.isFinite(valor) ? valor : 0;
};

/** Y-m-d de una fecha en la hora local del navegador (toISOString() la pasaría a UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

const lineaVacia = (centro = "") => ({ tipo: "A", tercero: "", tercero_nombre: "", centro_costo: centro, ingreso: "", valor: "" });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            strGuardado: "",

            // Crear y ver
            strFecha: fechaLocal(hoy),
            strConcepto: "",
            /** `presuconpes.nombre_conpes` es VARCHAR(100). */
            largoConcepto: 100,
            tiposMovimiento: { A: "Aumenta", D: "Disminuye" },
            arrIngresos: [],
            arrCentros: [],
            objLinea: lineaVacia(),
            arrLineas: [],
            isModalTerceros: false,
            strBuscarTercero: "",
            isBuscandoTercero: false,
            pausa: null,
            arrTerceros: [],

            // Buscar: del 1 de enero a hoy.
            objBuscar: { numero: "", texto: "", fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy), estado: "" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            /** El documento está activo, su fecha abierta y el usuario puede escribir: Ver lo edita. */
            isEditable: false,
            objDocumento: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Ver de un documento que no se puede editar: el formulario solo se consulta. */
        soloLectura() {
            return this.intTipoPagina === 2 && !this.isEditable;
        },
        /** Lo que el usuario puede guardar: fecha, detalle y líneas. */
        huellaDocumento() {
            return huella({ fecha: this.strFecha, concepto: this.strConcepto, lineas: this.arrLineas.map((linea) => [linea.tipo, linea.ingreso, linea.tercero, linea.centro_costo, linea.valor]) });
        },
        /**
         * Crear: el usuario escribió el detalle, llenó la línea que agrega o agregó líneas (la
         * fecha, el tipo y el centro de costo por defecto no cuentan). Ver: difiere de lo cargado.
         */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.strConcepto.trim() !== "" || this.arrLineas.length > 0 || this.objLinea.tercero !== "" || this.objLinea.ingreso !== "" || String(this.objLinea.valor) !== "";
            }
            return this.intTipoPagina === 2 && this.isEditable && this.strGuardado !== "" && this.huellaDocumento !== this.strGuardado;
        },
        total() {
            return this.arrLineas.reduce((suma, linea) => suma + Number(linea.valor), 0);
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            const botones = [];
            for (let pagina = inicio; pagina <= fin; pagina++) {
                botones.push(pagina);
            }
            return botones;
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        protegerSalida(() => this.hayCambios);
        if (pageType === 1) {
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.isEditable = this.$refs.isEditable.value === "1";
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda(1);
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

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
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

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({
                icon: "warning",
                title: titulo,
                text: texto,
                showCancelButton: true,
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar",
            });
            return result.isConfirmed;
        },

        // Crear y ver

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strFecha = objData.fecha;
            this.cargarOpciones(objData);
        },

        cargarOpciones(objData) {
            this.arrIngresos = objData.ingresos;
            this.arrCentros = objData.centros;
            this.objLinea = lineaVacia(this.arrCentros.length ? this.arrCentros[0].code : "");
        },

        /** Como Registro de contratos: la lista se carga al abrir y se filtra mientras se escribe. */
        abrirTerceros() {
            this.strBuscarTercero = "";
            this.arrTerceros = [];
            this.isModalTerceros = true;
            this.$nextTick(() => this.$refs.buscarTercero?.focus());
            this.getTerceros();
        },

        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.getTerceros(), 300);
        },

        async getTerceros() {
            this.isBuscandoTercero = true;
            const objData = await this.post("terceros", { buscar: this.strBuscarTercero });
            this.isBuscandoTercero = false;
            this.arrTerceros = objData.status ? objData.data : [];
        },

        elegirTercero(tercero) {
            this.objLinea.tercero = tercero.document;
            this.objLinea.tercero_nombre = tercero.name;
            this.isModalTerceros = false;
        },

        agregarLinea() {
            const linea = this.objLinea;
            const ingreso = this.arrIngresos.find((item) => item.code === linea.ingreso);
            if (!ingreso || linea.tercero === "" || linea.centro_costo === "" || String(linea.valor) === "") {
                this.alerta("Falta información para poder agregar.");
                return;
            }
            if (!(parseNumber(linea.valor) > 0)) {
                this.alerta("El valor debe ser mayor a cero.");
                return;
            }
            this.arrLineas.push({
                tipo: linea.tipo,
                ingreso: ingreso.code,
                ingreso_nombre: ingreso.name,
                tercero: linea.tercero,
                tercero_nombre: linea.tercero_nombre,
                centro_costo: linea.centro_costo,
                valor: parseNumber(linea.valor),
            });
            linea.ingreso = "";
            linea.valor = "";
        },

        /** Como Acto administrativo: comas de miles mientras se escribe y hasta dos decimales. */
        escribirValor() {
            const limpio = String(this.objLinea.valor ?? "").replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const decimales = resto.join("").slice(0, 2);
            const conMiles = (entero || "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.objLinea.valor = limpio.includes(".") ? (conMiles || "0") + "." + decimales : conMiles;
        },

        /** Al salir del campo, con dos decimales. */
        formatearValor() {
            if (String(this.objLinea.valor) !== "") {
                this.objLinea.valor = formatNumber(parseNumber(this.objLinea.valor));
            }
        },

        async quitarLinea(index) {
            if (await this.confirmar("¿Está seguro de quitar este ingreso?")) {
                this.arrLineas.splice(index, 1);
            }
        },

        datosFormulario() {
            return {
                fecha: this.strFecha,
                concepto: this.strConcepto,
                lineas: JSON.stringify(this.arrLineas.map((linea) => ({
                    tipo: linea.tipo,
                    ingreso: linea.ingreso,
                    tercero: linea.tercero,
                    centro_costo: linea.centro_costo,
                    valor: linea.valor,
                }))),
            };
        },

        validarFormulario() {
            if (this.strFecha === "" || this.strConcepto.trim() === "") {
                this.alerta("Faltan datos para completar el registro.");
                return false;
            }
            if (this.strConcepto.trim().length > this.largoConcepto) {
                this.alerta(`El detalle no puede tener más de ${this.largoConcepto} caracteres.`);
                return false;
            }
            if (!this.arrLineas.length) {
                this.alerta("Se debe agregar por lo menos un ingreso para guardar.");
                return false;
            }
            return true;
        },

        async save() {
            if (this.isLoading || !this.validarFormulario() || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", this.datosFormulario());
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
        },

        async saveEdit() {
            if (this.isLoading || !this.objDocumento || !this.isEditable || !this.validarFormulario() || !(await this.confirmar("¿Está seguro de modificar el documento CONPES?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { ...this.datosFormulario(), documento: this.objDocumento.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
        },

        // Buscar

        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
                this.alerta("Seleccione las dos fechas o ninguna.");
                return;
            }
            if (this.objBuscar.fecha_inicial !== "" && this.objBuscar.fecha_inicial > this.objBuscar.fecha_final) {
                this.alerta("La fecha inicial no puede ser mayor a la fecha final.");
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
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        excel() {
            this.enviarFormulario("excel", { ...this.objBuscar });
        },

        ver(numero) {
            window.location.href = urlBase + "ver/" + numero;
        },

        async anular() {
            if (!this.objDocumento || !this.isEditable) {
                return;
            }
            const numero = this.objDocumento.number;
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Anular el documento CONPES ${numero}?`,
                input: "textarea",
                inputLabel: "¿Por qué desea anular el documento? También se anula su comprobante contable.",
                text: this.hayCambios ? "Los cambios sin guardar se perderán." : "",
                inputAttributes: { maxlength: 200 },
                showCancelButton: true,
                confirmButtonText: "Anular",
                cancelButtonText: "Cancelar",
                preConfirm: (razon) => {
                    if (String(razon ?? "").trim().length <= 10) {
                        Swal.showValidationMessage("La razón debe tener más de 10 caracteres.");
                        return false;
                    }
                    return razon;
                },
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { documento: numero, razon: result.value });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        // Ver

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { documento: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.objDocumento = null;
                this.strError = objData.msg;
                return;
            }
            this.objDocumento = objData.documento;
            this.strNumero = String(objData.documento.number);
            this.strConcepto = objData.documento.concept;
            this.strFecha = objData.documento.date;
            this.isEditable = this.isEditable && objData.puede_cambiar;
            if (this.isEditable) {
                this.cargarOpciones(objData);
            }
            this.arrLineas = objData.documento.lines.map((linea) => ({
                tipo: linea.movement,
                ingreso: linea.income,
                ingreso_nombre: linea.income_name,
                tercero: linea.third_party,
                tercero_nombre: linea.third_party_name,
                centro_costo: linea.cost_center,
                valor: linea.value,
            }));
            this.strGuardado = this.huellaDocumento;
        },

        /** Una carga completa, para que la barra muestre Guardar y Anular solo en un documento editable. */
        irA(numero) {
            const destino = String(numero ?? "").trim();
            if (destino === "" || (this.objDocumento && destino === String(this.objDocumento.number))) {
                this.strNumero = this.objDocumento ? String(this.objDocumento.number) : "";
                return;
            }
            window.location.href = urlBase + "ver/" + encodeURIComponent(destino);
        },

        pdf() {
            if (this.objDocumento) {
                this.enviarFormulario("pdf", { documento: this.objDocumento.number });
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
