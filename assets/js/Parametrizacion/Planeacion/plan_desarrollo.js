import Button from "../../Components/button.js";
import { formatNumber } from "../../utils/generales.js";

const app = {
    components: {
        "app-button": Button,
    },
    data() {
        return {
            isLoading: false,
            tabActiva: "edicion",

            // Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            arrBotones: [],
            arrData: [],

            // Filtros
            strCodigo: "",
            strBuscar: "",
            strEstadoFiltro: "S",

            // Formulario
            intConsecutivo: 0,
            strEstado: "S",
            strPeriodoTexto: "",
            namePdt: "",
            periodo: "",
            periodos: [],
            representante: "",
            fechaIni: "",
            fechaFin: "",
            vision: "",
            txtObjetivo: "",
            objetivos: [],
            arrConsecutivos: [],
            errores: [],

            // Resumen real
            resumen: {
                totales: {
                    lineas: 0,
                    planes_indicativos: 0,
                    indicadores: 0,
                    metas: 0,
                    proyectos: 0,
                    proyectos_inscritos: 0,
                    presupuesto_proyectos: 0,
                },
                lineas: [],
                planes_indicativos: [],
                proyectos: [],
            },
            currentController: null,
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 1) {
            this.getDatosIniciales();
        } else if (intPageVal == 2) {
            this.getEdit();
        } else if (intPageVal == 3) {
            this.getSearch();
        }
    },
    methods: {
        async getDatosIniciales() {
            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PlanDesarrollo/getDatosIniciales");
                const objData = await response.json();
                this.isLoading = false;
                this.representante = objData.representante || "";
                this.periodos = objData.periodos || [];
            } catch (error) {
                this.isLoading = false;
                Swal.fire("Error", "No fue posible cargar los datos iniciales.", "error");
            }
        },

        sugerirFechasPeriodo() {
            const p = this.periodos.find(item => item.id == this.periodo);
            if (p && !this.fechaIni && !this.fechaFin) {
                this.fechaIni = `${p.vigencia_inicial}-01-01`;
                this.fechaFin = `${p.vigencia_final}-12-31`;
            }
        },

        addObjetivo() {
            const texto = this.txtObjetivo.trim();
            if (!texto) {
                Swal.fire("Atención", "Digite el texto del objetivo antes de agregarlo.", "warning");
                return;
            }
            this.objetivos.push(texto);
            this.txtObjetivo = "";
        },

        delObjetivo(index) {
            this.objetivos.splice(index, 1);
        },

        validarFormulario() {
            this.errores = [];
            if (
                !this.namePdt.trim() ||
                !this.periodo ||
                !this.representante.trim() ||
                !this.fechaIni ||
                !this.fechaFin ||
                !this.vision.trim() ||
                this.objetivos.length === 0
            ) {
                Swal.fire("Atención", "Todos los campos marcados con (*) y al menos un objetivo son obligatorios.", "warning");
                return false;
            }
            if (this.fechaIni > this.fechaFin) {
                Swal.fire("Atención", "La fecha de fin no puede ser anterior a la fecha de inicio.", "warning");
                return false;
            }
            return true;
        },

        async save() {
            if (!this.validarFormulario()) {
                return false;
            }

            const vueObj = this;
            Swal.fire({
                title: "¿Estás segur@ de guardar?",
                text: "",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            }).then(async function (result) {
                if (!result.isConfirmed) return;

                const formData = new FormData();
                formData.append("data", JSON.stringify({
                    consecutivo: vueObj.intConsecutivo,
                    nombre_pdt: vueObj.namePdt,
                    periodo: vueObj.periodo,
                    representante: vueObj.representante,
                    fecha_inicio: vueObj.fechaIni,
                    fecha_final: vueObj.fechaFin,
                    vision: vueObj.vision,
                    objetivos: vueObj.objetivos,
                }));

                vueObj.isLoading = true;
                try {
                    const response = await fetch(base_url + "/Parametrizacion/Planeacion/PlanDesarrollo/guardar", {
                        method: "POST",
                        body: formData,
                    });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (objData.id && vueObj.intConsecutivo == 0) {
                            setTimeout(function () {
                                window.location.href = base_url + "/parametrizacion/planeacion/plan-desarrollo/ver/" + objData.id;
                            }, 1200);
                        } else if (vueObj.intConsecutivo > 0) {
                            vueObj.getEdit();
                        }
                    } else {
                        vueObj.errores = objData.errores || [];
                        Swal.fire("Error", objData.msg, "error");
                    }
                } catch (error) {
                    vueObj.isLoading = false;
                    Swal.fire("Error", "Ocurrió un error al comunicarse con el servidor. Intente nuevamente.", "error");
                }
            });
        },

        async getSearch(intPagina = 1) {
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo", this.strCodigo);
            formData.append("buscar", this.strBuscar);
            formData.append("estado", this.strEstadoFiltro);
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);

            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PlanDesarrollo/getBuscar", {
                    method: "POST",
                    body: formData,
                    signal,
                });
                const objData = await response.json();
                this.isLoading = false;
                this.arrData = objData.data || [];
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                    Swal.fire("Error", "No fue posible consultar los planes de desarrollo.", "error");
                }
            }
        },

        async getEdit() {
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo", codigo);

            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PlanDesarrollo/getDatos", {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();
                this.isLoading = false;

                if (objData.status) {
                    const data = objData.data;
                    this.intConsecutivo = data.id;
                    this.strEstado = data.estado;
                    this.strPeriodoTexto = data.periodo;
                    this.namePdt = data.nombre_pdt;
                    this.periodo = data.periodo_gobierno_id;
                    this.representante = data.nombre_mandatario;
                    this.fechaIni = data.fecha_inicio;
                    this.fechaFin = data.fecha_final;
                    this.vision = data.vision;
                    this.objetivos = data.objetivos || [];
                    this.periodos = objData.periodos || [];
                    this.resumen = objData.resumen || this.resumen;
                    this.arrConsecutivos = objData.consecutivos || [];
                } else if (objData.consecutivo > 0) {
                    window.location.href = base_url + "/parametrizacion/planeacion/plan-desarrollo/ver/" + objData.consecutivo;
                } else {
                    window.location.href = base_url + "/parametrizacion/planeacion/plan-desarrollo/buscar";
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("Error", "No fue posible cargar el plan de desarrollo.", "error");
            }
        },

        delPdt(id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Desea inactivar este Plan de Desarrollo?",
                text: "Solo se puede inactivar si no tiene líneas estratégicas, planes indicativos o proyectos activos.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, inactivar",
                cancelButtonText: "No, cancelar",
            }).then(async function (result) {
                if (!result.isConfirmed) return;

                const formData = new FormData();
                formData.append("id", id);
                vueObj.isLoading = true;
                try {
                    const response = await fetch(base_url + "/Parametrizacion/Planeacion/PlanDesarrollo/eliminar", {
                        method: "POST",
                        body: formData,
                    });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Inactivado", objData.msg, "success");
                        vueObj.getSearch(vueObj.intPagina);
                    } else {
                        Swal.fire("Atención", objData.msg, "warning");
                    }
                } catch (error) {
                    vueObj.isLoading = false;
                    Swal.fire("Error", "Ocurrió un error al inactivar el plan de desarrollo.", "error");
                }
            });
        },

        getBotones() {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        view(id) {
            window.location.href = base_url + "/parametrizacion/planeacion/plan-desarrollo/ver/" + id;
        },

        nextItem(type) {
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(e => e.id == id);
            if (type === "next" && this.arrConsecutivos[index + 1]) {
                id = this.arrConsecutivos[index + 1].id;
            } else if (type === "prev" && this.arrConsecutivos[index - 1]) {
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href = base_url + "/parametrizacion/planeacion/plan-desarrollo/ver/" + id;
        },

        formatFecha(fecha) {
            if (!fecha || typeof fecha !== "string") return "";
            const parts = fecha.split("-");
            return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : fecha;
        },

        formatMoney(valor) {
            return formatNumber(valor);
        },
    },
};

Vue.createApp(app).mount("#myapp");
