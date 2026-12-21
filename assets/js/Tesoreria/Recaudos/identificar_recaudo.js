/**
 * Tesorería > Identificar recaudo por clasificar: crear (tipo_pagina 1), ver
 * (tipo_pagina 2) and buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php, which reads and
 * saves it through Modules\Tesoreria\RecaudoPorClasificar\Identificacion like
 * the legacy teso-identificar.php pages. The screen keeps the legacy rules on
 * purpose (see docs/es/tesoreria/identificar-recaudo.md): the lines, the taxpayer, the
 * cost center and the bank are those of the collection picked, and only the
 * date and the concept are typed.
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Tesoreria/Recaudos/IdentificarRecaudo";
const urlBuscar = base_url + "/tesoreria/recaudos/identificar/buscar";
const urlVer = base_url + "/tesoreria/recaudos/identificar/ver/";
const urlRecaudo = base_url + "/tesoreria/recaudos/por-clasificar/ver/";
const claveBusqueda = "identificarRecaudoBuscar";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** What each status of an identification is called and painted. */
const estados = {
    S: { texto: "Activo", clase: "badge-success" },
    P: { texto: "Activo", clase: "badge-success" },
    N: { texto: "Anulado", clase: "badge-danger" },
    R: { texto: "Reversado", clase: "badge-warning" },
};

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const filtros = params.has("fecha_inicial") ? params : new URLSearchParams(params.has("recibo") ? sessionStorage.getItem(claveBusqueda) ?? "" : "");
        const hoy = new Date();
        return {
            isLoading: false,
            urlRecaudo,

            // Crear
            intConsecutivo: "",
            strFecha: ymd(hoy),
            strVigencia: "",
            strConcepto: "",
            objRecaudo: null,
            strLetras: "",

            strModal: "",
            strBuscarModal: "",
            arrModal: [],

            // Buscar: the legacy screen opened blank; this one proposes the current month.
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                concepto: filtros.get("concepto") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
            },
            isBuscado: false,
            objBuscado: null,
            intResaltado: Number(params.get("recibo") ?? 0),
            arrData: [],

            // Ver
            objIngreso: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Crear only: a collection picked or a concept typed (the date is a default). */
        hayCambios() {
            return this.objRecaudo !== null || this.strConcepto.trim() !== "";
        },
        arrLineas() {
            return this.objRecaudo ? this.objRecaudo.lines : [];
        },
        totalLineas() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.value), 0);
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

        estado(estado) {
            return estados[estado] ?? { texto: estado, clase: "badge-warning" };
        },

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("getDatosIniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // The number the voucher takes is computed again when saving.
            this.intConsecutivo = objData.consecutivo;
            this.strVigencia = objData.vigencia;
        },

        abrirModal() {
            this.strModal = "recaudos";
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        async buscarModal() {
            this.isLoading = true;
            const objData = await this.post("getRecaudosPendientes", { buscar: this.strBuscarModal });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        /** Picking loads what the collection identifies; the typed date and concept stay as they were. */
        async elegirRecaudo(item) {
            this.isLoading = true;
            const objData = await this.post("getRecaudo", { recaudo: item.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objRecaudo = objData.recaudo;
            this.strLetras = objData.letras;
            this.strModal = "";
        },

        async save() {
            // The legacy screen asked for the concept, the date and the bank of the collection.
            if (this.strConcepto.trim() === "" || this.strFecha === "" || this.objRecaudo === null || !this.objRecaudo.has_bank) {
                this.alerta("Falta informacion para Crear la Cuenta");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Guardar?",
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
                recaudo: this.objRecaudo.number,
                fecha: this.strFecha,
                concepto: this.strConcepto,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, a saved identification opens in Ver.
            await Swal.fire({ icon: "success", title: objData.msg, text: "Ingreso No. " + objData.consecutivo, confirmButtonText: "Continuar", timer: 3000 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBuscar() {
            // The legacy screen asked for both dates or none.
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
                this.alerta("Falta digitar fecha");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("getBuscar", this.objBuscar);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // Without any filter the legacy screen asked for one instead of listing.
            this.isBuscado = Object.values(this.objBuscar).some((valor) => valor !== "");
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            const params = new URLSearchParams(this.objBuscar);
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        verIngreso(ingreso) {
            window.location.href = urlVer + ingreso;
        },

        async anular(ingreso) {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Seguro que quiere anular el recaudo por identificar?",
                showDenyButton: true,
                confirmButtonText: "Anular",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                if (result.isDenied) {
                    this.alerta("No se anulo el recaudo", "info");
                }
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { ingreso: ingreso.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // The list shows the new status, the search staying as it was.
            await this.getBuscar();
        },

        /**
         * The Excel recomputes the search on the server with the filters of
         * the last Buscar, so it lists every identification found.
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

        async getDatos(ingreso) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { ingreso });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objIngreso = objData.ingreso;
            this.strLetras = objData.letras;
            this.objVecinos = objData.vecinos;
            this.strNumero = objData.ingreso.number;
        },

        /** Opens another identification: the arrows go to the one before or after, Enter to the number typed. */
        irA(ingreso) {
            const numero = String(ingreso ?? "").trim();
            if (numero === "" || numero === String(this.objIngreso.number)) {
                this.strNumero = this.objIngreso.number;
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
            input.name = "ingreso";
            input.value = this.objIngreso.number;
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
