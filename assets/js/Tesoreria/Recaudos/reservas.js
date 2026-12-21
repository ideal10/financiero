/**
 * Tesorería > Recaudo > Reservas: crear (tipo_pagina 1), ver (2) and
 * buscar (3). Ver edits an active collection when the user may write. The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/ReservasController.php, which
 * reads and saves it through Modules\Tesoreria\Reservas as the legacy
 * teso-*Reservas-ccpet.php pages did (see docs/es/tesoreria/reservas.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/tesoreria/recaudos/reservas/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

/** Searches start on this year: from January 1 to today. */
const fechaInicialBusqueda = `${hoy.getFullYear()}-01-01`;
const fechaFinalBusqueda = fechaLocal(hoy);

/** What Crear can lose: the header and the value typed on each line. */
const capturaCrear = (vue) => ({
    fecha: vue.strFecha,
    vigencia: vue.strVigencia,
    acuerdo: vue.strAcuerdo,
    concepto: vue.strConcepto.trim(),
    valores: vue.arrIngresos.map((ingreso) => [ingreso.id, String(ingreso.typed)]),
});

/** What Ver can change and save: the date, the concept and the value of each line. */
const capturaEditar = (vue) => ({
    fecha: vue.strFecha,
    concepto: vue.strConcepto,
    valores: vue.objReserva ? vue.objReserva.lines.map((linea) => [linea.id, String(linea.typed)]) : [],
});

const app = {
    data() {
        return {
            isLoading: false,
            isCabeceraOculta: false,
            isFiltrosOcultos: false,

            // Crear
            intConsecutivo: "",
            strFecha: "",
            strVigencia: "",
            strAcuerdo: "",
            strConcepto: "",
            arrAcuerdos: [],
            arrVigencias: [],
            arrIngresos: [],

            // Buscar: the dates start on this year and the screen searches on opening.
            objBuscar: { numero: "", acuerdo: "", fecha_inicial: fechaInicialBusqueda, fecha_final: fechaFinalBusqueda },
            strPorPagina: "10",
            objBuscado: null,
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            isEditable: false,
            objReserva: null,
            objVecinos: { previous: null, next: null },
            objTopes: {},
            strNumero: "",
            strError: "",

            /** 1 crear, 2 ver, 3 buscar. */
            intTipoPagina: 0,
            /** Crear and Ver: the form as it was loaded, to tell unsaved changes. */
            strGuardado: "",
        };
    },
    computed: {
        hayCambios() {
            if (this.strGuardado === "") {
                return false;
            }
            if (this.intTipoPagina === 1) {
                return huella(capturaCrear(this)) !== this.strGuardado;
            }
            if (this.intTipoPagina === 2) {
                return this.isEditable && huella(capturaEditar(this)) !== this.strGuardado;
            }
            return false;
        },
        /** As the legacy screen, the total adds the whole part of each value (parseInt). */
        total() {
            return this.arrIngresos.reduce((suma, ingreso) => suma + Math.trunc(Number(ingreso.typed) || 0), 0);
        },
        totalAdicionado() {
            return this.arrIngresos.reduce((suma, ingreso) => suma + Number(ingreso.value || 0), 0);
        },
        totalEdicion() {
            return this.objReserva ? this.objReserva.lines.reduce((suma, linea) => suma + Math.trunc(Number(linea.typed ?? linea.value) || 0), 0) : 0;
        },
        totalTopes() {
            return this.objReserva ? this.objReserva.lines.reduce((suma, linea) => suma + Number(this.objTopes[linea.id] ?? linea.value), 0) : 0;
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
        if (pageType === 1 || pageType === 2) {
            protegerSalida(() => this.hayCambios);
        }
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

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        /** A typed value as pesos while it is typed: "$" and comma thousands, the decimals as typed. */
        pesos(valor) {
            const crudo = String(valor ?? "");
            if (crudo === "") {
                return "";
            }
            const [entero, decimales] = crudo.split(".");
            const miles = (entero === "" ? "0" : entero).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return "$" + miles + (decimales === undefined ? "" : "." + decimales);
        },

        /**
         * Keeps the digits (and one point with up to two decimals) of what is
         * typed in a value field as the line's number, shows it as pesos and
         * puts the cursor back after the same digit.
         */
        escribirPesos(evento, fila) {
            const input = evento.target;
            const digitosAntes = input.value.slice(0, input.selectionStart).replace(/[^0-9.]/g, "").length;
            const [entero, ...resto] = input.value.replace(/[^0-9.]/g, "").split(".");
            let crudo = entero.replace(/^0+(?=\d)/, "");
            if (resto.length) {
                crudo += "." + resto.join("").slice(0, 2);
            }
            fila.typed = crudo;
            const mostrado = this.pesos(crudo);
            input.value = mostrado;
            let posicion = mostrado.startsWith("$") ? 1 : 0;
            for (let cuenta = 0; posicion < mostrado.length && cuenta < digitosAntes; posicion++) {
                if (/[0-9.]/.test(mostrado[posicion])) {
                    cuenta++;
                }
            }
            input.setSelectionRange(posicion, posicion);
        },

        /** The legacy check: whole parts, not negative and not above the ceiling. */
        fueraDeRango(valor, tope) {
            const entero = Math.trunc(Number(valor));
            return valor === "" || Number.isNaN(entero) || entero < 0 || entero > Math.trunc(Number(tope));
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

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intConsecutivo = objData.consecutivo;
            this.arrVigencias = objData.vigencias;
            // As the legacy screen: today's date and its year.
            this.strFecha = objData.fecha;
            const vigencia = objData.fecha.substring(0, 4);
            this.strVigencia = this.arrVigencias.includes(vigencia) ? vigencia : "";
            await this.getAcuerdos();
            this.strGuardado = huella(capturaCrear(this));
        },

        async cambiarVigencia() {
            this.strAcuerdo = "";
            this.arrIngresos = [];
            await this.getAcuerdos();
        },

        async getAcuerdos() {
            this.arrAcuerdos = [];
            if (this.strVigencia === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("acuerdos", { vigencia: this.strVigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrAcuerdos = objData.acuerdos;
        },

        async getIngresos() {
            this.arrIngresos = [];
            if (this.strAcuerdo === "" || this.strVigencia === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("ingresos", { acuerdo: this.strAcuerdo, vigencia: this.strVigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrIngresos = objData.ingresos.map((ingreso) => ({ ...ingreso, typed: ingreso.value }));
        },

        async save() {
            if (this.strFecha === "" || this.strVigencia === "" || this.strAcuerdo === "" || this.strConcepto.trim() === "") {
                this.isCabeceraOculta = false;
                this.alerta("Falta información para guardar. Verifique que todos los campos estén diligenciados.", "warning");
                return;
            }
            if (this.arrIngresos.some((ingreso) => this.fueraDeRango(ingreso.typed, ingreso.value))) {
                this.alerta("Hay valores menores a 0 o mayores al valor adicionado.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de guardar?", "Se guardará la reserva con los ingresos del acuerdo."))) {
                return;
            }
            const valores = Object.fromEntries(this.arrIngresos.map((ingreso) => [ingreso.id, ingreso.typed]));
            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                vigencia: this.strVigencia,
                acuerdo: this.strAcuerdo,
                concepto: this.strConcepto,
                valores: JSON.stringify(valores),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            const { fecha_inicial, fecha_final } = this.objBuscar;
            if ((fecha_inicial === "") !== (fecha_final === "")) {
                this.alerta("Falta digitar fecha", "warning");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isBuscado = true;
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        ver(numero) {
            window.location.href = urlBase + "ver/" + numero;
        },

        /** The Excel recomputes the last search on the server with every collection found, not only this page. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario("excel", this.objBuscado);
        },

        // ---------- Ver ----------

        async getDatos(reserva) {
            this.isLoading = true;
            const objData = await this.post("datos", { reserva });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                this.objVecinos = objData.vecinos ?? this.objVecinos;
                return;
            }
            const datos = objData.reserva;
            datos.lines = datos.lines.map((linea) => ({ ...linea, typed: linea.value }));
            this.objReserva = datos;
            this.objVecinos = objData.vecinos;
            this.objTopes = objData.topes;
            this.strNumero = String(datos.number);
            this.strFecha = datos.date;
            this.strConcepto = datos.concept;
            this.strGuardado = huella(capturaEditar(this));
        },

        irA(reserva) {
            const numero = String(reserva ?? "").trim();
            if (numero === "" || numero === String(this.objReserva.number)) {
                this.strNumero = String(this.objReserva.number);
                return;
            }
            // A full load, so the toolbar (Anular) matches the collection shown.
            window.location.href = urlBase + "ver/" + encodeURIComponent(numero);
        },

        pdf() {
            if (this.objReserva) {
                this.enviarFormulario("pdf", { reserva: this.objReserva.number });
            }
        },

        async anular() {
            if (!this.objReserva) {
                return;
            }
            const numero = this.objReserva.number;
            if (!(await this.confirmar(`¿Desea anular la reserva ${numero}?`, this.hayCambios ? "Los cambios sin guardar se perderán." : this.objReserva.concept))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { reserva: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        async saveEdit() {
            if (!this.objReserva) {
                return;
            }
            if (!this.isEditable) {
                this.alerta("Solo se pueden editar las reservas activas.", "warning");
                return;
            }
            if (this.strFecha === "" || this.strConcepto.trim() === "") {
                this.isCabeceraOculta = false;
                this.alerta("Falta información para guardar. Verifique que todos los campos estén diligenciados.", "warning");
                return;
            }
            const lineas = this.objReserva.lines;
            if (lineas.some((linea) => this.fueraDeRango(linea.typed, this.objTopes[linea.id] ?? linea.value))) {
                this.alerta("Hay valores menores a 0 o mayores al valor adicionado.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de guardar los cambios?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", {
                reserva: this.objReserva.number,
                fecha: this.strFecha,
                concepto: this.strConcepto,
                valores: JSON.stringify(Object.fromEntries(lineas.map((linea) => [linea.id, linea.typed]))),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
