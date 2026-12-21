/**
 * Tesorería > Pago > Notas DB y CR Bancos: crear (tipo_pagina 1), ver (2),
 * which also edits an active note and annuls it, and buscar (3). The data comes from
 * app/Http/Controllers/Tesoreria/Pagos/NotasBancariasController.php, which
 * reads and saves it through Modules\Tesoreria\NotaBancaria as the legacy
 * teso-*notasbancarias_new.php pages did (see docs/es/tesoreria/notas-bancarias.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/tesoreria/pagos/notas-bancarias/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

const lineaVacia = () => ({ centro_costo: "", documento: "", cuenta_bancaria: "", cuenta: null, gasto: "", valor: "" });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            strGuardado: "",

            // Crear y ver
            strFecha: fechaLocal(hoy),
            strTipoMov: "",
            strConcepto: "",
            arrTipos: [],
            arrCentros: [],
            arrCuentas: [],
            arrGastos: [],
            objLinea: lineaVacia(),
            arrLineas: [],
            isModalCuentas: false,
            strBuscarCuenta: "",

            // Buscar: as the legacy screen, from January 1 to today.
            objBuscar: { numero: "", texto: "", fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy), estado: "" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            /** The note is active, its date open and the user may write: Ver edits it. */
            isEditable: false,
            objNota: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Values the user can save in a bank note: date, concept and lines. */
        huellaNota() {
            return huella({ fecha: this.strFecha, concepto: this.strConcepto, lineas: this.arrLineas.map((linea) => [linea.centro_costo, linea.documento, linea.cuenta_bancaria, linea.gasto, linea.valor]) });
        },
        /**
         * Create: the user wrote a concept, filled the line being added or added lines (the default
         * date, type and cost center do not count). Ver: differs from what was loaded.
         */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.strConcepto.trim() !== "" || this.arrLineas.length > 0 || this.objLinea.documento.trim() !== "" || this.objLinea.cuenta_bancaria.trim() !== "" || this.objLinea.gasto !== "" || String(this.objLinea.valor) !== "";
            }
            return this.intTipoPagina === 2 && this.isEditable && this.strGuardado !== "" && this.huellaNota !== this.strGuardado;
        },
        total() {
            return this.arrLineas.reduce((suma, linea) => suma + Number(linea.valor), 0);
        },
        cuentasFiltradas() {
            const texto = this.strBuscarCuenta.trim().toLowerCase();
            if (texto === "") {
                return this.arrCuentas;
            }
            return this.arrCuentas.filter((cuenta) => [cuenta.number, cuenta.bank, cuenta.bank_name, cuenta.account, cuenta.account_name].some((valor) => String(valor).toLowerCase().includes(texto)));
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
            this.arrTipos = objData.tipos;
            this.strTipoMov = objData.tipos.length ? objData.tipos[0].value : "";
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            if (this.arrCentros.length) {
                this.objLinea.centro_costo = this.arrCentros[0].code;
                this.getGastos();
            }
        },

        /** The charges and their accounts depend on the cost center and the date. */
        async getGastos() {
            const gastoElegido = this.objLinea.gasto;
            this.arrGastos = [];
            this.objLinea.gasto = "";
            if (this.objLinea.centro_costo === "" || this.strFecha === "") {
                return;
            }
            const objData = await this.post("gastos", { fecha: this.strFecha, centro_costo: this.objLinea.centro_costo });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrGastos = objData.gastos;
            if (this.arrGastos.some((gasto) => gasto.code === gastoElegido && gasto.account !== "")) {
                this.objLinea.gasto = gastoElegido;
            }
        },

        abrirCuentas() {
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
        },

        elegirCuenta(cuenta) {
            this.objLinea.cuenta_bancaria = cuenta.number;
            this.objLinea.cuenta = cuenta;
            this.isModalCuentas = false;
        },

        async getCuenta() {
            this.objLinea.cuenta = null;
            if (this.objLinea.cuenta_bancaria.trim() === "") {
                return;
            }
            const objData = await this.post("cuenta", { cuenta_bancaria: this.objLinea.cuenta_bancaria });
            if (!objData.status) {
                this.objLinea.cuenta_bancaria = "";
                this.alerta(objData.msg);
                return;
            }
            this.objLinea.cuenta = objData.cuenta;
        },

        agregarLinea() {
            const linea = this.objLinea;
            const gasto = this.arrGastos.find((item) => item.code === linea.gasto);
            if (linea.centro_costo === "" || linea.documento.trim() === "" || !linea.cuenta || !gasto || String(linea.valor) === "") {
                this.alerta("Se debe diligenciar todos los campos para agregar.");
                return;
            }
            if (!(Number(linea.valor) > 0)) {
                this.alerta("El valor de la nota debe ser mayor a cero.");
                return;
            }
            this.arrLineas.push({
                centro_costo: linea.centro_costo,
                documento: linea.documento.trim(),
                cuenta_bancaria: linea.cuenta.number,
                banco: linea.cuenta.bank_name,
                gasto: gasto.code,
                gasto_label: gasto.label,
                gasto_nombre: gasto.name,
                valor: Number(linea.valor),
            });
            linea.gasto = "";
            linea.valor = "";
        },

        async quitarLinea(index) {
            if (await this.confirmar("¿Está seguro de quitar esta nota?")) {
                this.arrLineas.splice(index, 1);
            }
        },

        datosFormulario() {
            return {
                fecha: this.strFecha,
                concepto: this.strConcepto,
                lineas: JSON.stringify(this.arrLineas.map((linea) => ({
                    centro_costo: linea.centro_costo,
                    documento: linea.documento,
                    cuenta_bancaria: linea.cuenta_bancaria,
                    gasto: linea.gasto,
                    valor: linea.valor,
                }))),
            };
        },

        validarFormulario() {
            if (this.strFecha === "" || this.strConcepto.trim() === "") {
                this.alerta("Falta información para guardar la nota bancaria.");
                return false;
            }
            if (!this.arrLineas.length) {
                this.alerta("Se debe agregar por lo menos una nota para guardar.");
                return false;
            }
            return true;
        },

        async save() {
            if (this.isLoading || !this.validarFormulario() || !(await this.confirmar("¿Está seguro de guardar la nota bancaria?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", { ...this.datosFormulario(), tipo_mov: this.strTipoMov });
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
            if (this.isLoading || !this.objNota || !this.isEditable || !this.validarFormulario() || !(await this.confirmar("¿Está seguro de modificar la nota bancaria?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { ...this.datosFormulario(), nota: this.objNota.number });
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
            if (!this.objNota || !this.isEditable) {
                return;
            }
            const numero = this.objNota.number;
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Anular la nota bancaria ${numero}?`,
                input: "textarea",
                inputLabel: "¿Por qué desea anular la nota bancaria?",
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
            const objData = await this.post("anular", { nota: numero, razon: result.value });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulada", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        // Ver

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { nota: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.objNota = null;
                this.strError = objData.msg;
                return;
            }
            this.objNota = objData.nota;
            this.strNumero = String(objData.nota.number);
            this.strConcepto = objData.nota.concept;
            this.isEditable = this.isEditable && objData.puede_cambiar;
            if (!this.isEditable) {
                return;
            }
            this.strFecha = objData.nota.date;
            this.strConcepto = objData.nota.concept;
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            this.arrLineas = objData.nota.lines.map((linea) => ({
                centro_costo: linea.cost_center,
                documento: linea.document,
                cuenta_bancaria: linea.bank_account,
                banco: linea.bank_name,
                gasto: linea.charge,
                gasto_label: `${linea.charge_type} - ${linea.charge}`,
                gasto_nombre: linea.charge_name,
                valor: linea.value,
            }));
            this.strGuardado = this.huellaNota;
            this.objLinea.centro_costo = this.arrCentros.length ? this.arrCentros[0].code : "";
            this.getGastos();
        },

        /** A full load, so the toolbar shows Guardar and Anular only for an editable note. */
        irA(numero) {
            const destino = String(numero ?? "").trim();
            if (destino === "" || (this.objNota && destino === String(this.objNota.number))) {
                this.strNumero = this.objNota ? String(this.objNota.number) : "";
                return;
            }
            window.location.href = urlBase + "ver/" + encodeURIComponent(destino);
        },

        pdf() {
            if (this.objNota) {
                this.enviarFormulario("pdf", { nota: this.objNota.number });
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
