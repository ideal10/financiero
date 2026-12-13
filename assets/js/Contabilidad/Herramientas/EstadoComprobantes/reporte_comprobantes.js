/**
 * What the Contabilidad > Herramientas > Estado comprobantes > Estructura
 * report screens share: the filters (kept in the URL after Buscar, so a
 * screen opened with them searches right away), the folding filters, the
 * rows rendered in batches as the table scrolls, the double click that opens
 * the voucher and the legacy reflect page.
 *
 * Each screen's script calls crearReporte() with its controller and route
 * and mounts the result on #myapp. The controller answers getDatos (the
 * voucher types and the default dates), getReporte (objReporte, whose
 * `entries` are the rows; each row may carry voucher_category,
 * voucher_type_code, voucher_number and reflect_page) and exportar (the
 * Excel, recomputed with the filters of the last Buscar).
 */

/**
 * Posts the filters of the last Buscar to the controller's exportar in a new
 * tab, which answers with the Excel of the whole report.
 *
 * @param {string} url the controller's exportar
 * @param {object|null} filtros the filters of the last Buscar, null before the first one
 */
export function exportarFiltros(url, filtros) {
    if (!filtros) {
        Swal.fire("Atención!", "Genere el reporte primero.", "warning");
        return;
    }
    const form = document.createElement("form");
    form.method = "post";
    form.target = "_blank";
    form.action = url;
    Object.entries(filtros).forEach(([clave, valor]) => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = clave;
        input.value = valor;
        form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/**
 * @param {object} opciones
 * @param {string} opciones.controlador the controller's path, e.g. "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesIncompletos"
 * @param {string} opciones.reporte the screen's route, e.g. "/contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos"
 * @param {string[]} [opciones.filtros] the filters the screen posts, read from the URL on opening
 * @param {function(object): object} [opciones.preparar] turns getReporte's data into objReporte, when it does not come with `entries`
 */
export function crearReporte({ controlador, reporte, filtros = ["fecha", "fecha2", "tipocomprobante"], preparar = (data) => data }) {
    const urlControlador = base_url + controlador;
    const urlReporte = base_url + reporte;

    return {
        data() {
            const params = new URLSearchParams(window.location.search);
            return {
                isLoading: false,
                isFiltrosOcultos: false,
                arrTipos: [],
                objFiltros: Object.fromEntries(filtros.map((filtro) => [filtro, params.get(filtro) ?? ""])),
                objGenerado: null,
                objReporte: null,
                intFilasVisibles: filasPorTanda,
                floatAltoFila: 0,
            };
        },
        computed: {
            /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
            arrFilasVisibles() {
                return this.objReporte ? this.objReporte.entries.slice(0, this.intFilasVisibles) : [];
            },
            hayMasFilas() {
                return this.objReporte !== null && this.intFilasVisibles < this.objReporte.entries.length;
            },
            /**
             * Height of the empty row standing in for the rows not rendered yet,
             * so the scrollbar has its final size from the start.
             */
            altoPendiente() {
                return this.hayMasFilas ? (this.objReporte.entries.length - this.intFilasVisibles) * this.floatAltoFila : 0;
            },
        },
        watch: {
            /** Folding the filters makes the table taller, so it may need more rows. */
            isFiltrosOcultos() {
                this.$nextTick(() => this.programarAjuste());
            },
        },
        async mounted() {
            this.alRedimensionar = () => this.programarAjuste();
            window.addEventListener("resize", this.alRedimensionar);
            await this.getDatos();
            const params = new URLSearchParams(window.location.search);
            if (filtros.some((filtro) => params.has(filtro))) {
                this.generar();
            }
        },
        beforeUnmount() {
            window.removeEventListener("resize", this.alRedimensionar);
        },
        methods: {
            /** Shared text formatter (funciones_generales.js), so the table does not show everything in capitals. */
            textoOracion,

            /** Runs ajustarFilas() once per frame at most, as the table scrolls. */
            programarAjuste() {
                if (this.isAjustePendiente) {
                    return;
                }
                this.isAjustePendiente = true;
                requestAnimationFrame(() => {
                    this.isAjustePendiente = false;
                    this.ajustarFilas();
                });
            },

            /** Renders the rows down to the visible part of the table, plus a margin. */
            ajustarFilas() {
                const contenedor = this.$refs.contenedor;
                const pendiente = this.$refs.pendiente;
                if (!contenedor || !pendiente || !this.hayMasFilas) {
                    return;
                }
                this.medirAltoFila();
                const inicioPendiente = pendiente.getBoundingClientRect().top - contenedor.getBoundingClientRect().top;
                const faltante = contenedor.clientHeight + margenPrevio - inicioPendiente;
                if (faltante <= 0) {
                    return;
                }
                const filas = Math.max(filasPorTanda, Math.ceil(faltante / this.floatAltoFila));
                this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.objReporte.entries.length);
                this.$nextTick(() => this.ajustarFilas());
            },

            /** The average height of the rows rendered, used to size the empty row. */
            medirAltoFila() {
                const filas = this.$refs.contenedor.querySelectorAll("tr.fila-comprobante");
                if (filas.length === 0) {
                    return;
                }
                const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
                if (alto > 0) {
                    this.floatAltoFila = alto;
                }
            },

            /**
             * The voucher types of the filter, and the legacy default dates
             * (January 1 of this year and today) for the empty ones.
             */
            async getDatos() {
                const objData = await this.post("/getDatos", new FormData());
                if (objData?.status) {
                    this.arrTipos = objData.tipos ?? [];
                    if ("fecha" in this.objFiltros) {
                        this.objFiltros.fecha ||= objData.fecha;
                        this.objFiltros.fecha2 ||= objData.fecha2;
                    }
                }
            },

            async generar() {
                const filtros = { ...this.objFiltros };
                const formData = new FormData();
                Object.entries(filtros).forEach(([clave, valor]) => formData.append(clave, valor));

                this.isLoading = true;
                const objData = await this.post("/getReporte", formData);
                this.isLoading = false;
                if (!objData) {
                    return;
                }
                if (!objData.status) {
                    Swal.fire("Atención!", objData.msg, "warning");
                    return;
                }
                this.objGenerado = filtros;
                this.objReporte = preparar(objData.data);
                this.intFilasVisibles = filasPorTanda;
                this.$refs.contenedor.scrollTop = 0;
                this.$nextTick(() => this.ajustarFilas());
                window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
            },

            /** The Excel of the whole report, recomputed with the filters of the last Buscar. */
            exportar() {
                exportarFiltros(urlControlador + "/exportar", this.objGenerado);
            },

            /**
             * The voucher in the voucher screen
             * (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}),
             * in another tab, as the legacy double click did.
             */
            abrirComprobante(fila) {
                if (!fila.voucher_category) {
                    return;
                }
                const ruta = [fila.voucher_category, fila.voucher_type_code, fila.voucher_number].map(encodeURIComponent).join("/");
                window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
            },

            /** The legacy reflect page of the voucher type, with ?consecutivo=, in another tab. */
            reflejar(fila) {
                window.open(base_url + "/" + fila.reflect_page + "?consecutivo=" + encodeURIComponent(fila.voucher_number));
            },

            async post(ruta, formData) {
                try {
                    const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                    return await response.json();
                } catch (error) {
                    Swal.fire("Error", "No se pudo consultar el reporte.", "error");
                    return null;
                }
            },
        },
    };
}
