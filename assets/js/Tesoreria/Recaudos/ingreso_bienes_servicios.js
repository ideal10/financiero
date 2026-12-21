/**
 * Tesorería > Ingresos bienes y servicios: crear (tipo_pagina 1), ver
 * (tipo_pagina 2) and buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/IngresoBienesServiciosController.php, which reads
 * and saves it through Modules\Tesoreria\BienesServicios (Receipt*) like the
 * legacy teso-ingresoBienesServicios.php. The screen keeps the legacy rules
 * on purpose: Vigencia does not follow the date typed (the receipt is saved
 * with the date's year), choosing a settlement replaces the date, the concept
 * and the withholdings, and the VAT of the lines may come from the settlement
 * chosen before (see ReceiptCatalog::settlement()).
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Tesoreria/Recaudos/IngresoBienesServicios";
const urlCrear = base_url + "/tesoreria/recaudos/bienes-servicios/crear";
const urlBuscar = base_url + "/tesoreria/recaudos/bienes-servicios/buscar";
const urlVer = base_url + "/tesoreria/recaudos/bienes-servicios/ver/";
const claveBusqueda = "ingresoBienesServiciosBuscar";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** The screen before a settlement is chosen. */
const liquidacionVacia = () => ({
    value: 0,
    third_party: "",
    third_party_name: "",
    lines: [],
    vat: { rows: [], total: 0 },
    vat_withheld: 0,
    general_withheld: 0,
});

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const filtros = params.has("fecha_inicial") ? params : new URLSearchParams(params.has("recibo") ? sessionStorage.getItem(claveBusqueda) ?? "" : "");
        const hoy = new Date();
        return {
            isLoading: false,
            strTab: "orden",

            intConsecutivo: "",
            strFecha: ymd(hoy),
            strVigencia: String(hoy.getFullYear()),
            strModo: "",
            objCuenta: { numero: "", nombre: "" },
            strLiquidacion: "",
            arrLiquidaciones: [],
            strConcepto: "",
            objLiquidacion: liquidacionVacia(),
            strLetras: "",

            arrRetencionesDisponibles: [],
            arrRetenciones: [],
            objRetencion: { id: "", porcentaje: "", valor: "" },

            strModal: "",
            strBuscarModal: "",
            arrModal: [],

            // Buscar: the legacy screen proposed the current month.
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                concepto: filtros.get("concepto") ?? "",
                documento: filtros.get("documento") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), 0, 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
            },
            isBuscado: false,
            objBuscado: null,
            intResaltado: Number(params.get("recibo") ?? 0),
            arrData: [],

            // Ver
            objRecibo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Crear only: something chosen or typed that leaving would lose (the date and the vigencia are defaults). */
        hayCambios() {
            return this.strModo !== "" || this.objCuenta.numero.trim() !== "" || this.strLiquidacion !== "" || this.strConcepto.trim() !== "" || this.arrRetenciones.length > 0;
        },
        totalLineas() {
            return this.objLiquidacion.lines.reduce((total, linea) => total + Number(linea.total), 0);
        },
        totalRetenciones() {
            return this.arrRetenciones.reduce((total, retencion) => total + Number(retencion.value), 0);
        },
        totalIngreso() {
            return Number(this.objLiquidacion.value) - this.totalRetenciones + Number(this.objLiquidacion.vat.total);
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 1) {
            protegerSalida(() => this.hayCambios);
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            // The legacy screen searched the current month as soon as it opened.
            this.getBuscar();
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar", timer: 2500 });
        },

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
        },

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("getDatosIniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intConsecutivo = objData.consecutivo;
            this.arrLiquidaciones = objData.liquidaciones;
            this.arrRetencionesDisponibles = objData.retenciones;
            this.strLetras = objData.letras;
        },

        /** The bank account only stays while Banco is chosen, as on the legacy screen. */
        cambiarModo() {
            if (this.strModo !== "banco") {
                this.objCuenta = { numero: "", nombre: "" };
            }
        },

        /** Choosing a settlement, or Seleccione..., replaces what the legacy screen replaced, added withholdings included. */
        async cambiarLiquidacion() {
            this.isLoading = true;
            const objData = await this.post("getLiquidacion", {
                liquidacion: this.strLiquidacion,
                iva: JSON.stringify(this.objLiquidacion.lines.map((linea) => linea.vat)),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            const datos = objData.data;
            this.strConcepto = datos.concept;
            this.strFecha = datos.date;
            this.strVigencia = datos.fiscal_year;
            this.strLetras = datos.in_words;
            this.arrRetenciones = datos.withholdings;
            this.objLiquidacion = {
                value: datos.value,
                third_party: datos.third_party,
                third_party_name: datos.third_party_name,
                lines: datos.lines,
                vat: datos.vat,
                vat_withheld: datos.vat_withheld,
                general_withheld: datos.general_withheld,
            };
        },

        abrirCuentas() {
            this.strModal = "cuentas";
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarCuentas();
        },

        async buscarCuentas() {
            this.isLoading = true;
            const objData = await this.post("getCuentasBancarias", { buscar: this.strBuscarModal });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        elegirCuenta(cuenta) {
            this.objCuenta = { numero: cuenta.number, nombre: cuenta.account_name };
            this.strModal = "";
        },

        elegirRetencion() {
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            // The legacy screen proposed the percentage only when the field was empty.
            if (retencion && this.objRetencion.porcentaje === "") {
                this.objRetencion.porcentaje = retencion.percentage;
            }
        },

        agregarRetencion() {
            if (this.objRetencion.id === "" || this.objRetencion.valor === "") {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            // The legacy screen saved the id, padded to two digits, as the withholding's code.
            this.arrRetenciones.push({
                code: retencion.id.length > 1 ? retencion.id : "0" + retencion.id,
                name: retencion.code + " - " + retencion.name,
                percentage: this.objRetencion.porcentaje,
                value: this.objRetencion.valor,
                type: "N",
            });
            this.objRetencion = { id: "", porcentaje: "", valor: "0" };
        },

        async eliminarRetencion(index) {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Eliminar?",
                showDenyButton: true,
                confirmButtonText: "Eliminar",
                denyButtonText: "Cancelar",
            });
            if (result.isConfirmed) {
                this.arrRetenciones.splice(index, 1);
            } else if (result.isDenied) {
                this.alerta("No se elimino", "info");
            }
        },

        async save() {
            if (this.strFecha === "" || this.strModo === "") {
                this.alerta("Faltan datos para completar el registro");
                return;
            }
            if (this.strModo === "banco" && this.objCuenta.nombre === "") {
                this.alerta("Faltan cuenta bancaria");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de guardar?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                if (result.isDenied) {
                    this.alerta("No se guardo", "info");
                }
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                modo: this.strModo,
                cuenta: this.objCuenta.numero,
                banco: this.objCuenta.nombre,
                liquidacion: this.strLiquidacion,
                concepto: this.strConcepto,
                tercero: this.objLiquidacion.third_party,
                valor: this.objLiquidacion.value,
                lineas: JSON.stringify(this.objLiquidacion.lines),
                retenciones: JSON.stringify(this.arrRetenciones),
                reteiva: this.objLiquidacion.vat_withheld,
                retegeneral: this.objLiquidacion.general_withheld,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, a saved receipt opens a new one.
            await Swal.fire({ icon: "success", title: objData.msg, text: "Recibo No. " + objData.consecutivo, confirmButtonText: "Continuar", timer: 3000 });
            permitirSalida();
            window.location.href = urlCrear;
        },

        // ---------- Buscar ----------

        async getBuscar() {
            if (this.objBuscar.fecha_inicial === "" && this.objBuscar.fecha_final === "") {
                this.alerta("Faltan ingresar fechas");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("getBuscar", this.objBuscar);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isBuscado = true;
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            const params = new URLSearchParams(this.objBuscar);
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        verRecibo(recibo) {
            window.location.href = urlVer + recibo;
        },

        /**
         * The Excel recomputes the search on the server with the filters of
         * the last Buscar, so it lists every receipt found.
         */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/excel";
            Object.entries(this.objBuscado).forEach(([clave, valor]) => {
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

        // ---------- Ver ----------

        async getDatos(recibo) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { recibo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objRecibo = objData.recibo;
            this.strLetras = objData.letras;
            this.objVecinos = objData.vecinos;
            this.strNumero = objData.recibo.number;
        },

        /** Opens another receipt: the arrows go to the one before or after, Enter to the number typed. */
        irA(recibo) {
            const numero = String(recibo ?? "").trim();
            if (numero === "" || numero === String(this.objRecibo.number)) {
                this.strNumero = this.objRecibo.number;
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        pdf() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "recibo";
            input.value = this.objRecibo.number;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
