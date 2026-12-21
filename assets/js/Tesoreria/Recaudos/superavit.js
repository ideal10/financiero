/**
 * Tesorería > Recaudo > Superávit: crear (tipo_pagina 1), ver (2), which
 * also edits an active surplus and annuls it, and buscar (3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/SuperavitController.php, which
 * reads and saves it through Modules\Tesoreria\Superavit as the legacy
 * teso-*Superavit-ccpet.php pages did (see docs/es/tesoreria/superavit.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/tesoreria/recaudos/superavit/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

/** What Ver can change and save on an active surplus: the date, the concept and the value of each line. */
const editables = (vue) => ({
    fecha: vue.strFecha,
    concepto: vue.strConcepto,
    valores: vue.objSuperavit ? vue.objSuperavit.lines.map((linea) => [linea.id, String(linea.typed)]) : [],
});
/** Searches start on this year: from January 1 to today. */
const fechaInicialBusqueda = `${hoy.getFullYear()}-01-01`;
const fechaFinalBusqueda = fechaLocal(hoy);

const app = {
    data() {
        return {
            isLoading: false,

            // Crear y editar
            strFecha: "",
            strVigencia: "",
            strAcuerdo: "",
            strConcepto: "",
            arrAcuerdos: [],
            arrVigencias: [],
            arrIngresos: [],
            strSinIngresos: "",

            // Buscar: as the legacy screen, nothing is listed until the user searches; the dates start on this year.
            objBuscar: { numero: "", acuerdo: "", fecha_inicial: fechaInicialBusqueda, fecha_final: fechaFinalBusqueda },
            strPorPagina: "10",
            objBuscado: null,
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            /** The surplus is active and the user may write: Ver edits it. */
            isEditable: false,
            /** Ver: the header folded so the table takes the whole height. */
            isCabeceraOculta: false,
            objSuperavit: null,
            objVecinos: { previous: null, next: null },
            objTopes: {},
            strNumero: "",
            strError: "",

            /** 1 crear, 2 ver, 3 buscar. */
            intTipoPagina: 0,
            /** Ver: the editable values as last loaded. */
            strGuardado: "",
        };
    },
    computed: {
        /** Crear: something chosen or typed that leaving would lose. Ver: the date, the concept or a value differ from what was loaded. */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.strFecha !== "" || this.strVigencia !== "" || this.strAcuerdo !== "" || this.strConcepto.trim() !== "" || this.arrIngresos.some((ingreso) => String(ingreso.typed) !== String(ingreso.value));
            }
            if (this.intTipoPagina === 2) {
                return this.isEditable && this.strGuardado !== "" && huella(editables(this)) !== this.strGuardado;
            }
            return false;
        },
        /** As the legacy screen, the total adds the whole part of each value (parseInt). */
        total() {
            return this.arrIngresos.reduce((suma, ingreso) => suma + Math.trunc(Number(ingreso.typed) || 0), 0);
        },
        totalEdicion() {
            return this.objSuperavit ? this.objSuperavit.lines.reduce((suma, linea) => suma + Math.trunc(Number(linea.typed ?? linea.value) || 0), 0) : 0;
        },
        totalTopes() {
            return this.objSuperavit ? this.objSuperavit.lines.reduce((suma, linea) => suma + Number(this.objTopes[linea.id] ?? linea.value), 0) : 0;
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

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrAcuerdos = objData.acuerdos;
            this.arrVigencias = objData.vigencias;
        },

        limpiarIngresos() {
            this.arrIngresos = [];
            this.getIngresos();
        },

        cambiarAcuerdo() {
            // The agreement's own year is the one with its additions; picking it saves a step.
            const acuerdo = this.arrAcuerdos.find((e) => String(e.id) === this.strAcuerdo);
            if (acuerdo && this.arrVigencias.includes(acuerdo.fiscal_year)) {
                this.strVigencia = acuerdo.fiscal_year;
            }
            this.limpiarIngresos();
        },

        async getIngresos() {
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
            const acuerdo = this.arrAcuerdos.find((e) => String(e.id) === this.strAcuerdo);
            this.strSinIngresos = acuerdo && acuerdo.fiscal_year !== this.strVigencia
                ? `El acuerdo pertenece a la vigencia ${acuerdo.fiscal_year}. Seleccione esa vigencia para cargar sus ingresos.`
                : `El acuerdo no tiene adiciones de ingresos en la vigencia ${this.strVigencia}.`;
        },

        async save() {
            if (this.strFecha === "" || this.strVigencia === "" || this.strAcuerdo === "" || this.strConcepto.trim() === "") {
                this.alerta("Falta informacion para guardar.", "warning");
                return;
            }
            if (this.arrIngresos.some((ingreso) => this.fueraDeRango(ingreso.typed, ingreso.value))) {
                this.alerta("Hay valores menores a 0 o mayores al valor adicionado.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de guardar?"))) {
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

        /** The Excel recomputes the last search on the server with every surplus found, not only this page. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario("excel", this.objBuscado);
        },

        // ---------- Ver ----------

        async getDatos(superavit) {
            this.isLoading = true;
            const objData = await this.post("datos", { superavit });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const datos = objData.superavit;
            datos.lines = datos.lines.map((linea) => ({ ...linea, typed: linea.value }));
            this.objSuperavit = datos;
            this.objVecinos = objData.vecinos;
            this.objTopes = objData.topes;
            this.strNumero = String(datos.number);
            this.strFecha = datos.date;
            this.strConcepto = datos.concept;
            this.strGuardado = huella(editables(this));
        },

        irA(superavit) {
            const numero = String(superavit ?? "").trim();
            if (numero === "" || numero === String(this.objSuperavit.number)) {
                this.strNumero = String(this.objSuperavit.number);
                return;
            }
            window.location.href = urlBase + "ver/" + encodeURIComponent(numero);
        },

        pdf() {
            this.enviarFormulario("pdf", { superavit: this.objSuperavit.number });
        },

        async anular() {
            if (!this.objSuperavit) {
                return;
            }
            const numero = this.objSuperavit.number;
            if (!(await this.confirmar(`¿Desea anular el superávit ${numero}?`, this.hayCambios ? "Los cambios sin guardar se perderán." : this.objSuperavit.concept))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { superavit: numero });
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
            if (!this.objSuperavit) {
                return;
            }
            if (!this.isEditable || this.objSuperavit.status !== "S") {
                this.alerta("Solo se pueden editar los superávit activos.", "warning");
                return;
            }
            if (this.strFecha === "" || this.strConcepto.trim() === "") {
                this.isCabeceraOculta = false;
                this.alerta("Falta informacion para guardar.", "warning");
                return;
            }
            const lineas = this.objSuperavit.lines;
            if (lineas.some((linea) => this.fueraDeRango(linea.typed, this.objTopes[linea.id] ?? linea.value))) {
                this.alerta("Hay valores menores a 0 o mayores al valor adicionado.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de guardar los cambios?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", {
                superavit: this.objSuperavit.number,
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
