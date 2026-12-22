/**
 * Parametrización > Tesorería > Terceros > Buscar: lists the third parties,
 * opens one and exports the search to Excel. The data comes from
 * app/Http/Controllers/Parametrizacion/Tesoreria/TercerosController.php
 * (BusquedaTerceroQuery; see docs/es/tesoreria/terceros.md). Replaces
 * teso-buscaterceros.php.
 */
const urlBase = base_url + "/parametrizacion/tesoreria/terceros/";

/** How many page buttons the pager shows. */
const BOTONES_PAGINA = 8;

const app = {
    data() {
        return {
            isLoading: false,
            objFiltros: { text: "", type: "", status: "" },
            strPorPagina: "25",
            arrResultados: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
            pausa: null,
            intConsulta: 0,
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
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(), 300);
        },

        async buscar(pagina = 1) {
            clearTimeout(this.pausa);
            const consulta = ++this.intConsulta;
            this.intPagina = pagina;
            this.isLoading = true;
            const formData = new FormData();
            Object.entries(this.objFiltros).forEach(([filtro, valor]) => formData.append(filtro, valor));
            formData.append("per_page", this.strPorPagina);
            formData.append("page", pagina);
            let objData;
            try {
                objData = await (await fetch(urlBase + "busqueda", { method: "POST", body: formData })).json();
            } catch (error) {
                objData = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            // Una respuesta que llega tarde no reemplaza la de la última búsqueda.
            if (consulta !== this.intConsulta) {
                return;
            }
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

        abrir(tercero) {
            window.location.href = urlBase + "editar/" + tercero.id;
        },

        /** The Excel of every third party the filters find, made by the server. */
        excel() {
            if (!this.arrResultados.length) {
                Swal.fire("Atención!", "No puede exportar sin datos", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excel";
            Object.entries(this.objFiltros).forEach(([filtro, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = filtro;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

Vue.createApp(app).mount("#myapp");
