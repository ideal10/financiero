/**
 * Presupuesto > CDP > Buscar: lists the 201 CDPs with their balance, opens
 * one, annuls an unused one and exports the page. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php, which
 * reads it through Modules\Presupuesto\Cdp like the legacy ccp-cdp-buscar.php
 * did (see docs/es/cdp-buscar.md). The export is still made by
 * presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php,
 * which gets the rows with the legacy field names.
 */
const urlBase = base_url + "/presupuesto/procesos/cdp/";
const urlExportar = base_url + "/presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php";

/** How many page buttons the pager shows, as CANT_BTNS did. */
const BOTONES_PAGINA = 8;

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Y-m-d of a local date. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    data() {
        const hoy = new Date();
        return {
            isLoading: false,
            puedeAnular: false,
            strTexto: "",
            strNumero: "",
            strFechaInicial: ymd(new Date(hoy.getFullYear(), 0, 1)),
            strFechaFinal: ymd(hoy),
            strEstado: "",
            strPorPagina: "25",
            estados: {
                S: { nombre: "Activo", clase: "badge-success" },
                C: { nombre: "Completo", clase: "badge-primary" },
                R: { nombre: "Reversado", clase: "badge-danger" },
                N: { nombre: "Anulado", clase: "badge-danger" },
            },
            arrResultados: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
            pausa: null,
        };
    },
    computed: {
        arrBotones() {
            let inicio = Math.max(1, this.intPagina - Math.floor(BOTONES_PAGINA / 2));
            inicio = Math.max(1, Math.min(inicio, this.intPaginas - BOTONES_PAGINA + 1));
            const fin = Math.min(this.intPaginas, inicio + BOTONES_PAGINA - 1);
            return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
        },
    },
    mounted() {
        this.puedeAnular = this.$refs.puedeAnular.value === "1";
        this.buscar();
    },
    methods: {
        async post(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        /** Searches again shortly after the user stops typing, as the legacy watchers searched on every key. */
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(), 300);
        },

        async buscar(pagina = 1) {
            this.intPagina = pagina;
            this.isLoading = true;
            const objData = await this.post("busqueda", {
                text: this.strTexto,
                number: this.strNumero,
                date_from: this.strFechaInicial,
                date_to: this.strFechaFinal,
                status: this.strEstado,
                per_page: this.strPorPagina,
                page: pagina,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.arrResultados = [];
                this.intTotal = 0;
                this.intPaginas = 1;
                Swal.fire({ icon: "error", title: "Error!", text: objData.msg, confirmButtonText: "Continuar" });
                return;
            }
            this.arrResultados = objData.data;
            this.intTotal = objData.total;
            this.intPaginas = objData.paginas;
        },

        ver(cdp) {
            window.location.href = urlBase + "ver/" + cdp.number + "?vigencia=" + cdp.fiscalYear;
        },

        async anular(cdp) {
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de anular el CDP Nº " + cdp.number + "?",
                text: "Sus líneas quedan en 0 y la solicitud de CDP, si la tiene, vuelve a quedar activa.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { fiscal_year: cdp.fiscalYear, cdp: cdp.number });
            this.isLoading = false;
            Swal.fire(objData.status ? "Estado actualizado" : "Error", objData.msg, objData.status ? "success" : "error");
            this.buscar(this.intPagina);
        },

        /** Posts the rows on screen to the legacy export, with the fields it reads. */
        exportar(tipo) {
            if (!this.arrResultados.length) {
                Swal.fire("Atención!", "No puede exportar sin datos", "warning");
                return;
            }
            const filas = this.arrResultados.map((cdp) => ({
                vigencia: cdp.fiscalYear,
                consvigencia: cdp.number,
                valor: cdp.value,
                saldo: cdp.headerBalance,
                saldoCdp: cdp.balance,
                solicita: cdp.requestedBy,
                objeto: cdp.purpose,
                fecha: cdp.date,
                estado: cdp.status,
            }));
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlExportar;
            [["action", tipo], ["data", JSON.stringify(filas)]].forEach(([nombre, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
