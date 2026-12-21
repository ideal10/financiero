/**
 * Tesorería > Cambio de banco > Modificar banco egreso and Modificar banco
 * egreso nómina: the search (tipo_pagina 3) and the view (tipo_pagina 2).
 * The data comes from app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoController.php
 * (or CambioBancoEgresoNomina.php), which reads it through
 * Modules\Tesoreria\CambioBanco.
 */
import { exportarPost, formatNumber } from "../../utils/generales.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** The screens this file serves, by the path segment of their routes. */
const pantallas = {
    egresos: { controlador: "CambioBancoEgreso", claveBusqueda: "cambioBancoEgresoBuscar" },
    "egresos-nomina": { controlador: "CambioBancoEgresoNomina", claveBusqueda: "cambioBancoEgresoNominaBuscar" },
};
const segmento = window.location.pathname.match(/\/cambio-banco\/([^/]+)\//)?.[1];
const ruta = segmento in pantallas ? segmento : "egresos";
const urlControlador = base_url + "/Tesoreria/Pagos/" + pantallas[ruta].controlador;
const urlBuscar = base_url + "/tesoreria/cambio-banco/" + ruta + "/buscar";
const urlVer = base_url + "/tesoreria/cambio-banco/" + ruta + "/ver/";
const claveBusqueda = pantallas[ruta].claveBusqueda;

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        // Coming back from the view (?egreso=N only) restores the last search of this tab.
        const filtros = params.has("tipo") ? params : new URLSearchParams(sessionStorage.getItem(claveBusqueda) ?? "");
        return {
            isLoading: false,

            // Buscar
            strTipo: filtros.get("tipo") === "cambios" ? "cambios" : "egresos",
            strBuscar: filtros.get("buscar") ?? "",
            strTercero: filtros.get("tercero") ?? "",
            selectPorPagina: filtros.get("por_pagina") ?? "10",
            intResaltado: Number(params.get("egreso") ?? 0),
            intPagina: Number(filtros.get("pagina") ?? 1),
            intInicioPagina: 1,
            intTotalBotones: 1,
            intTotalPaginas: 1,
            intTotalResultados: 0,
            arrBotones: [],
            arrData: [],

            // Ver
            intEgreso: "",
            objEgreso: null,
            objVecinos: { previous: null, next: null },
            arrCuentas: [],
            strValorLetras: "",
            isEditable: false,
            strError: "",
            objForm: { forma_pago: "cheque", cuenta: "", referencia: "", causa: "" },
            strGuardado: "",
        };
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
    computed: {
        /** The bank change differs from what was loaded; only an editable disbursement can have unsaved changes. */
        hayCambios() {
            return this.isEditable && this.strGuardado !== "" && huella(this.objForm) !== this.strGuardado;
        },
        /** Cheques are drawn only on current accounts. */
        cuentasDisponibles() {
            return this.arrCuentas.filter((cuenta) => this.objForm.forma_pago !== "cheque" || cuenta.type === "Corriente");
        },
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
                params.set("egreso", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
            params.delete("egreso");
            sessionStorage.setItem(claveBusqueda, params.toString());
        },

        viewItem(egreso) {
            window.location.href = urlVer + egreso;
        },

        async getDatos(egreso) {
            const formData = new FormData();
            formData.append("egreso", egreso);

            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getDatos", { method: "POST", body: formData });
                const objData = await response.json();
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                const egresoData = objData.egreso;
                this.objEgreso = egresoData;
                this.intEgreso = egresoData.number;
                this.objVecinos = objData.vecinos;
                this.arrCuentas = objData.cuentas;
                this.strValorLetras = objData.valor_letras;
                this.isEditable = objData.puede_guardar;
                this.objForm = {
                    forma_pago: egresoData.method,
                    cuenta: egresoData.account,
                    referencia: egresoData.reference,
                    causa: egresoData.change ? egresoData.change.reason : "",
                };
                this.strGuardado = huella(this.objForm);
            } catch (error) {
                this.strError = "No se pudo cargar el egreso.";
            } finally {
                this.isLoading = false;
            }
        },

        async goTo(egreso) {
            if (egreso && Number(egreso) !== Number(this.objEgreso?.number)) {
                if (!(await confirmarDescartar(this.hayCambios))) {
                    this.intEgreso = this.objEgreso.number;
                    return;
                }
                permitirSalida();
                window.location.href = urlVer + Number(egreso);
            }
        },

        /** A cheque cannot stay on a savings account. */
        checkAccount() {
            if (!this.cuentasDisponibles.some((cuenta) => cuenta.account === this.objForm.cuenta)) {
                this.objForm.cuenta = "";
            }
        },

        async save() {
            if (this.objForm.cuenta === "") {
                Swal.fire("Atención!", "Seleccione la cuenta bancaria.", "warning");
                return;
            }
            if (this.objForm.causa.trim() === "") {
                Swal.fire("Atención!", "Falta la causa del cambio.", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de actualizar la información?",
                text: "Se cambiará el banco del egreso " + this.objEgreso.number + " y de su comprobante contable. Solo se permite un cambio por egreso.",
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            const formData = new FormData();
            formData.append("egreso", this.objEgreso.number);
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

        accountLabel(account, number) {
            const cuenta = this.arrCuentas.find((item) => item.account === account);
            return cuenta ? cuenta.number + " - " + cuenta.bank + " - Cuenta " + cuenta.type : account + " - " + number;
        },

        /** Y-m-d → d/m/Y. */
        formatDate(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? partes[2] + "/" + partes[1] + "/" + partes[0] : fecha;
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
