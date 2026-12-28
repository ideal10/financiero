import { formatNumber } from "../../utils/generales.js";

const ENDPOINT_BASE = `${base_url}/Presupuesto/Herramientas/CertificadoContratosTercero`;
const PDF_URL = `${base_url}/presupuesto/herramientas/certificado-contratos-tercero/pdf`;

const anioActual = new Date().getFullYear();

const app = {
    data() {
        return {
            isLoading: false,
            isModalTercero: false,

            // Filtros principales
            strDocumento: "",
            strNombreTercero: "",
            strFechaInicial: `${anioActual}-01-01`,
            strFechaFinal: `${anioActual}-12-31`,
            strFechaExpedicion: new Date().toISOString().split("T")[0],

            // Firma
            strFirmaNombre: "",
            strFirmaCargo: "",
            objFirma: {
                tiene_firma: false,
                firma_id: 0,
                nombre: "",
                cargo: "",
            },

            // Resultado de consulta
            bConsultado: false,
            objTercero: null,
            arrContratos: [],
            intTotalContratos: 0,
            dblValorTotal: 0,

            // Modal de terceros (compatibilidad con modalTerceros.php y paginacion.php)
            intPagina: 1,
            intTotalPaginas: 1,
            selectPorPagina: 25,
            arrData: [],
            arrBotones: [],
            strBuscar: "",
        };
    },
    mounted() {
        this.cargarDatosIniciales();
    },
    methods: {
        async cargarDatosIniciales() {
            this.isLoading = true;
            try {
                const response = await fetch(`${ENDPOINT_BASE}/getDatosIniciales`);
                const objData = await response.json();
                if (objData.status) {
                    if (objData.fecha_actual) {
                        this.strFechaExpedicion = objData.fecha_actual;
                    }
                    if (objData.firma) {
                        this.aplicarFirma(objData.firma, true);
                    }
                }
            } catch (error) {
                console.error(error);
                Swal.fire(
                    "Error",
                    "No fue posible cargar la configuración inicial del certificado. Intente recargar la página.",
                    "error"
                );
            } finally {
                this.isLoading = false;
            }
        },

        aplicarFirma(firma, limpiarSiNoTiene = false) {
            this.objFirma = {
                tiene_firma: Boolean(firma && firma.tiene_firma),
                firma_id: firma?.firma_id || 0,
                nombre: firma?.nombre || "",
                cargo: firma?.cargo || "",
            };

            if (this.objFirma.tiene_firma) {
                this.strFirmaNombre = this.objFirma.nombre;
                this.strFirmaCargo = this.objFirma.cargo;
            } else if (limpiarSiNoTiene) {
                this.strFirmaNombre = "";
                this.strFirmaCargo = "";
            }
        },

        async onChangeFechaExpedicion() {
            if (!this.strFechaExpedicion) return;
            try {
                const formData = new FormData();
                formData.append("fecha_expedicion", this.strFechaExpedicion);
                const response = await fetch(`${ENDPOINT_BASE}/getFirma`, {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();
                if (objData.status && objData.firma) {
                    this.aplicarFirma(objData.firma, false);
                }
            } catch (error) {
                console.error(error);
            }
        },

        abrirModalTercero() {
            this.isModalTercero = true;
            this.strBuscar = this.strDocumento || "";
            this.getSearch(1, "terceros");
        },

        async getSearch(pagina = 1, tipo = "terceros") {
            if (tipo !== "terceros") return;
            this.intPagina = pagina;
            this.isLoading = true;
            try {
                const formData = new FormData();
                formData.append("paginas", this.selectPorPagina);
                formData.append("pagina", this.intPagina);
                formData.append("buscar", this.strBuscar);

                const response = await fetch(`${ENDPOINT_BASE}/getBuscar`, {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();

                this.arrData = Array.isArray(objData.data) ? objData.data : [];
                this.intTotalPaginas = Number(objData.total_pages) || 1;
                this.arrBotones = [];
                const inicio = Number(objData.start_page) || 1;
                const limite = Number(objData.limit_page) || 2;
                for (let i = inicio; i < limite; i++) {
                    this.arrBotones.push(i);
                }
            } catch (error) {
                console.error(error);
                Swal.fire(
                    "Error",
                    "No se pudo consultar el listado de terceros. Intente nuevamente.",
                    "error"
                );
            } finally {
                this.isLoading = false;
            }
        },

        selectItem(data, tipo) {
            if (tipo === "tercero" && data) {
                this.strDocumento = data.cedulanit || "";
                this.strNombreTercero = data.nombre || "";
                this.isModalTercero = false;
                this.consultarContratos();
            }
        },

        validarFiltros() {
            if (!this.strDocumento || this.strDocumento.trim() === "") {
                Swal.fire(
                    "Campo requerido",
                    "Debe seleccionar o ingresar el documento (CC / NIT) del tercero.",
                    "warning"
                );
                return false;
            }
            if (!this.strFechaInicial || !this.strFechaFinal) {
                Swal.fire(
                    "Fechas requeridas",
                    "Debe indicar la fecha inicial y la fecha final del periodo a certificar.",
                    "warning"
                );
                return false;
            }
            if (this.strFechaInicial > this.strFechaFinal) {
                Swal.fire(
                    "Rango inválido",
                    "La fecha inicial no puede ser mayor que la fecha final.",
                    "warning"
                );
                return false;
            }
            return true;
        },

        async consultarContratos() {
            if (!this.validarFiltros()) return;

            this.isLoading = true;
            try {
                const formData = new FormData();
                formData.append("documento", this.strDocumento.trim());
                formData.append("fecha_inicial", this.strFechaInicial);
                formData.append("fecha_final", this.strFechaFinal);
                formData.append("fecha_expedicion", this.strFechaExpedicion);

                const response = await fetch(`${ENDPOINT_BASE}/getContratos`, {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();

                if (!objData.status) {
                    this.bConsultado = false;
                    this.objTercero = null;
                    this.arrContratos = [];
                    this.intTotalContratos = 0;
                    this.dblValorTotal = 0;
                    Swal.fire(
                        "Atención",
                        objData.msg || "No fue posible consultar los contratos del tercero.",
                        "warning"
                    );
                    return;
                }

                this.bConsultado = true;
                this.objTercero = objData.tercero;
                this.strDocumento = objData.tercero?.cedulanit || this.strDocumento;
                this.strNombreTercero = objData.tercero?.nombre || "";
                this.arrContratos = Array.isArray(objData.contratos) ? objData.contratos : [];
                this.intTotalContratos = Number(objData.total_contratos) || 0;
                this.dblValorTotal = Number(objData.valor_total) || 0;

                if (objData.firma) {
                    this.aplicarFirma(objData.firma, false);
                }

                if (this.arrContratos.length === 0 && objData.msg) {
                    Swal.fire("Sin resultados", objData.msg, "info");
                }
            } catch (error) {
                console.error(error);
                Swal.fire(
                    "Error",
                    "Ocurrió un error al consultar los contratos del tercero. Intente nuevamente.",
                    "error"
                );
            } finally {
                this.isLoading = false;
            }
        },

        async generarPdf() {
            if (!this.validarFiltros()) return;

            if (!this.bConsultado || this.arrContratos.length === 0) {
                Swal.fire(
                    "Sin contratos para certificar",
                    "Primero consulte un tercero que tenga contratos aprobados en el rango de fechas seleccionado.",
                    "warning"
                );
                return;
            }

            if (!this.objFirma.tiene_firma && (!this.strFirmaNombre || !this.strFirmaCargo)) {
                const confirmacion = await Swal.fire({
                    title: "Firma incompleta",
                    text: "No hay firma guardada en Administración → Firmas y el nombre o cargo del firmante está vacío. ¿Desea generar el certificado de todos modos?",
                    icon: "question",
                    showCancelButton: true,
                    confirmButtonText: "Sí, generar PDF",
                    cancelButtonText: "Cancelar y completar",
                });
                if (!confirmacion.isConfirmed) {
                    return;
                }
            }

            const form = document.createElement("form");
            form.method = "POST";
            form.action = PDF_URL;
            form.target = "_blank";

            const campos = {
                documento: this.objTercero?.cedulanit || this.strDocumento.trim(),
                fecha_inicial: this.strFechaInicial,
                fecha_final: this.strFechaFinal,
                fecha_expedicion: this.strFechaExpedicion,
                firma_nombre: this.strFirmaNombre,
                firma_cargo: this.strFirmaCargo,
            };

            Object.entries(campos).forEach(([name, value]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value ?? "";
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
