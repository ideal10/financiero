/**
 * Presupuesto > CDP > Buscar: lists the 201 CDPs with their balance, opens
 * one and exports it. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php, which
 * reads it through Modules\Presupuesto\Cdp like the legacy ccp-cdp-buscar.php
 * did (see docs/es/presupuesto/cdp-buscar.md).
 */
const urlBase = base_url + "/presupuesto/procesos/cdp/";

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

        /** The filters on screen, as the search and the Excel read them. */
        filtros() {
            return {
                text: this.strTexto,
                number: this.strNumero,
                date_from: this.strFechaInicial,
                date_to: this.strFechaFinal,
                status: this.strEstado,
            };
        },

        async buscar(pagina = 1) {
            this.intPagina = pagina;
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.filtros(), per_page: this.strPorPagina, page: pagina });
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

        /** Filtra por un estado; vacío, todos. */
        elegirEstado(estado) {
            this.strEstado = estado;
            this.buscar();
        },

        /** La dirección del ver de un CDP. */
        enlace(cdp) {
            return urlBase + "ver/" + cdp.number + "?vigencia=" + cdp.fiscalYear;
        },

        ver(cdp) {
            window.location.href = this.enlace(cdp);
        },

        /** Qué parte del valor del CDP queda sin usar, de 0 a 100. */
        porcentajeSaldo(cdp) {
            return Math.round(Math.min(100, Math.max(0, (Number(cdp.balance) / Number(cdp.value)) * 100)));
        },

        /** Posts the fields to a page that answers with a file, in a new tab. */
        enviar(url, campos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            Object.entries(campos).forEach(([nombre, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor ?? "";
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /** The server makes the Excel or the PDF with every row the filters find. */
        exportar(tipo) {
            if (!this.arrResultados.length) {
                Swal.fire("Atención!", "No puede exportar sin datos", "warning");
                return;
            }
            this.enviar(urlBase + tipo, this.filtros());
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
