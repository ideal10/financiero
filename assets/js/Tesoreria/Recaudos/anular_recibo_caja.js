/**
 * Tesorería > Anular recibo de caja: buscar (tipo_pagina 3), with the Anular
 * button of each active receipt, and ver (tipo_pagina 2). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/AnularReciboCajaController.php, which reads and
 * annuls through Modules\Tesoreria\ReciboCaja\Anulacion like the legacy
 * teso-anularecibocaja.php and teso-anularrecibover.php. The screens keep the
 * legacy rules on purpose: Buscar needs a filter, a single date asks for the
 * other one, the number and the concept are matched exactly, and the PDF is
 * the legacy teso-pdfrecaja01.php with the fields the legacy Ver form posted.
 */
const urlControlador = base_url + "/Tesoreria/Recaudos/AnularReciboCaja";
const urlBuscar = base_url + "/tesoreria/recaudos/anular-recibos-caja/buscar";
const urlVer = base_url + "/tesoreria/recaudos/anular-recibos-caja/ver/";
const urlPdf = base_url + "/teso-pdfrecaja01.php";
const claveBusqueda = "anularReciboCajaBuscar";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        // Coming back from Ver (?recibo=N only) restores the last search.
        const filtros = params.has("numero") ? params : new URLSearchParams(params.has("recibo") ? sessionStorage.getItem(claveBusqueda) ?? "" : "");
        const hoy = new Date();
        return {
            isLoading: false,

            // Buscar: opens on the current month, up to today.
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                concepto: filtros.get("concepto") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
                por_pagina: filtros.get("por_pagina") ?? "10",
            },
            intPagina: Number(filtros.get("pagina") ?? 1),
            intResaltado: Number(params.get("recibo") ?? 0),
            intInicioPagina: 1,
            intTotalBotones: 1,
            intTotalPaginas: 1,
            intTotalResultados: 0,
            arrBotones: [],
            arrData: [],
            strMensaje: "",

            // Ver
            objRecibo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strLetras: "",
            strError: "",
        };
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            // Searches on opening: the current month, or the last search coming back from Ver.
            this.getSearch(this.intPagina);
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
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo) {
            const result = await Swal.fire({
                icon: "question",
                title: titulo,
                showDenyButton: true,
                confirmButtonText: "Aceptar",
                denyButtonText: "Cancelar",
            });
            return result.isConfirmed;
        },

        /** Posts fields to a page in a new tab, as the legacy forms did. */
        enviarFormulario(url, campos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            campos.forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor ?? "";
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // ---------- Buscar ----------

        /** As the legacy Buscar, a single date asks for the other one. */
        buscar() {
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
                this.alerta("Falta digitar fecha");
                return;
            }
            this.getSearch(1);
        },

        async getSearch(intPagina = 1) {
            this.intPagina = intPagina;
            this.isLoading = true;
            const objData = await this.post("getBuscar", { ...this.objBuscar, pagina: this.intPagina });
            this.isLoading = false;
            this.rememberSearch();
            if (!objData.status) {
                this.arrData = [];
                this.intTotalResultados = 0;
                this.strMensaje = objData.msg;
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
            this.strMensaje = this.arrData.length ? "" : "No hay resultados de su busqueda.";
        },

        /** Keeps the filters in the address, so coming back from Ver restores them. */
        rememberSearch() {
            const params = new URLSearchParams({ ...this.objBuscar, pagina: this.intPagina });
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        verRecibo(recibo) {
            window.location.href = urlVer + recibo;
        },

        /** Annuls an active receipt after confirming, then searches again, as the legacy screen did. */
        async anular(recibo) {
            if (!(await this.confirmar("Esta Seguro de Eliminar el Recibo de Caja No " + recibo))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { recibo });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar", timer: 2500 });
            this.getSearch(this.intPagina);
        },

        /** Every receipt of the search, not only this page, in the Excel of Modules\Tesoreria\ReciboCaja\CashReceiptSpreadsheet. */
        excel() {
            this.enviarFormulario(urlControlador + "/excel", Object.entries(this.objBuscar));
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

        /** Opens another receipt: the arrows go to the closest one before or after, Enter to the number typed. */
        irA(recibo) {
            const numero = String(recibo ?? "").trim();
            if (numero === "" || numero === String(this.objRecibo.number)) {
                this.strNumero = this.objRecibo.number;
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        /**
         * The fields of the legacy Ver form that teso-pdfrecaja01.php reads.
         * That form had no receipt type and no lines, so the PDF has neither.
         */
        pdf() {
            const recibo = this.objRecibo;
            this.enviarFormulario(urlPdf, [
                ["idcomp", recibo.number],
                ["fecha", recibo.date],
                ["estado", recibo.status],
                ["idrecaudo", recibo.settlement],
                ["modorec", recibo.mode],
                ["cb", recibo.bank_account_number],
                ["nbanco", recibo.bank_name],
                ["concepto", recibo.concept],
                ["tercero", recibo.third_party],
                ["ntercero", recibo.third_party_name],
                ["totalcf", recibo.lines.length ? formatNumber(recibo.total) : "0"],
                ["letras", this.strLetras],
            ]);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
