/**
 * Tesorería > Cambio de banco > Modificar banco recibo de caja: the search
 * (tipo_pagina 3) and the view (tipo_pagina 2). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/CambioBancoReciboController.php, which reads it
 * through Modules\Tesoreria\CambioBanco.
 */
import { exportarPost, formatNumber } from "../../utils/generales.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlControlador = base_url + "/Tesoreria/Recaudos/CambioBancoRecibo";
const urlBuscar = base_url + "/tesoreria/cambio-banco/recibos-caja/buscar";
const urlVer = base_url + "/tesoreria/cambio-banco/recibos-caja/ver/";
const claveBusqueda = "cambioBancoReciboBuscar";

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        // Coming back from the view (?recibo=N only) restores the last search of this tab.
        const filtros = params.has("tipo") ? params : new URLSearchParams(sessionStorage.getItem(claveBusqueda) ?? "");
        return {
            isLoading: false,

            // Buscar
            strTipo: filtros.get("tipo") === "cambios" ? "cambios" : "recibos",
            strBuscar: filtros.get("buscar") ?? "",
            strTercero: filtros.get("tercero") ?? "",
            selectPorPagina: filtros.get("por_pagina") ?? "10",
            intResaltado: Number(params.get("recibo") ?? 0),
            intPagina: Number(filtros.get("pagina") ?? 1),
            intInicioPagina: 1,
            intTotalBotones: 1,
            intTotalPaginas: 1,
            intTotalResultados: 0,
            arrBotones: [],
            arrData: [],

            // Ver
            intRecibo: "",
            objRecibo: null,
            objVecinos: { previous: null, next: null },
            arrCuentas: [],
            isEditable: false,
            strError: "",
            objForm: { cuenta: "", causa: "" },
            strGuardado: "",
        };
    },
    computed: {
        /** Whether the bank or the reason differ from what was loaded (only when the user can save). */
        hayCambios() {
            return this.isEditable && this.objRecibo !== null && huella(this.objForm) !== this.strGuardado;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 3) {
            this.getSearch(this.intPagina);
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        }
    },
    methods: {
        /** The Excel of the tab on screen, with every row of the search, in another tab. */
        excel() {
            exportarPost(urlControlador + "/excel", { tipo: this.strTipo, buscar: this.strBuscar, tercero: this.strTercero });
        },

        changeTab(tipo) {
            if (this.strTipo === tipo) {
                return;
            }
            this.strTipo = tipo;
            this.arrData = [];
            this.getSearch(1);
        },

        async getSearch(intPagina = 1) {
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("tipo", this.strTipo);
            formData.append("buscar", this.strBuscar);
            formData.append("tercero", this.strTercero);
            formData.append("pagina", this.intPagina);
            formData.append("por_pagina", this.selectPorPagina);

            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getBuscar", { method: "POST", body: formData });
                const objData = await response.json();
                if (objData.status === false) {
                    Swal.fire("Error", objData.msg, "error");
                    return;
                }
                this.arrData = objData.data;
                this.intPagina = objData.page;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.intTotalResultados = objData.total_records;
                this.arrBotones = [];
                for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                    this.arrBotones.push(i);
                }
                this.rememberSearch();
            } catch (error) {
                Swal.fire("Error", "No se pudo realizar la búsqueda.", "error");
            } finally {
                this.isLoading = false;
            }
        },

        /** Keeps the filters in the address, so coming back from the view restores them. */
        rememberSearch() {
            const params = new URLSearchParams({
                tipo: this.strTipo,
                buscar: this.strBuscar,
                tercero: this.strTercero,
                pagina: this.intPagina,
                por_pagina: this.selectPorPagina,
            });
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
            params.delete("recibo");
            sessionStorage.setItem(claveBusqueda, params.toString());
        },

        viewItem(recibo) {
            window.location.href = urlVer + recibo;
        },

        async getDatos(recibo) {
            const formData = new FormData();
            formData.append("recibo", recibo);

            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getDatos", { method: "POST", body: formData });
                const objData = await response.json();
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.objRecibo = objData.recibo;
                this.intRecibo = objData.recibo.number;
                this.objVecinos = objData.vecinos;
                this.arrCuentas = objData.cuentas;
                this.isEditable = objData.puede_guardar;
                // A receipt collected in cash has no bank yet: the user picks one.
                this.objForm = { cuenta: objData.recibo.collected_by === "caja" ? "" : objData.recibo.account, causa: "" };
                this.strGuardado = huella(this.objForm);
            } catch (error) {
                this.strError = "No se pudo cargar el recibo.";
            } finally {
                this.isLoading = false;
            }
        },

        async goTo(recibo) {
            if (recibo && Number(recibo) !== Number(this.objRecibo?.number)) {
                if (!(await confirmarDescartar(this.hayCambios))) {
                    this.intRecibo = this.objRecibo.number;
                    return;
                }
                permitirSalida();
                window.location.href = urlVer + Number(recibo);
            }
        },

        async save() {
            if (this.objForm.cuenta === "") {
                Swal.fire("Atención!", "Seleccione la cuenta bancaria.", "warning");
                return;
            }
            const esCaja = this.objRecibo.collected_by === "caja";
            if (!esCaja && this.objForm.cuenta === this.objRecibo.account) {
                Swal.fire("Atención!", "El recibo ya está en esa cuenta bancaria.", "warning");
                return;
            }
            if (this.objForm.causa.trim() === "") {
                Swal.fire("Atención!", "Falta la causa del cambio.", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de actualizar la información?",
                text: esCaja
                    ? "El recibo " + this.objRecibo.number + " y su comprobante contable pasarán de caja a la cuenta bancaria seleccionada. Si ya se registró una consignación con este dinero, el valor quedará duplicado en el banco."
                    : "Se cambiará el banco del recibo " + this.objRecibo.number + " y de su comprobante contable.",
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            const formData = new FormData();
            formData.append("recibo", this.objRecibo.number);
            Object.entries(this.objForm).forEach(([campo, valor]) => formData.append(campo, valor));

            // The loader sits above SweetAlert (z-index), so it is hidden before any alert shows.
            this.isLoading = true;
            let objData;
            try {
                const response = await fetch(urlControlador + "/guardar", { method: "POST", body: formData });
                objData = await response.json();
            } catch (error) {
                objData = { status: false, msg: "No se pudo guardar el cambio." };
            } finally {
                this.isLoading = false;
            }

            if (objData.status) {
                await Swal.fire("Guardado", objData.msg, "success");
                permitirSalida();
                window.location.reload();
            } else {
                Swal.fire("Atención!", objData.msg, "warning");
            }
        },

        /** Y-m-d → d/m/Y. */
        formatDate(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? partes[2] + "/" + partes[1] + "/" + partes[0] : fecha;
        },

        /** Y-m-d H:i:s → d/m/Y H:i. */
        formatDateTime(fecha) {
            const [dia, hora = ""] = String(fecha ?? "").split(" ");
            return (this.formatDate(dia) + " " + hora.slice(0, 5)).trim();
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
