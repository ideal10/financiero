import Button from "../../Components/button.js";

const app = {
    components: {
        "app-button": Button,
    },
    data() {
        return {
            isLoading: false,
            minYear: 2000,
            maxYear: 2099,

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
            strEstadoFiltro: "",

            // Formulario
            intConsecutivo: 0,
            vigenciaIni: "",
            vigenciaFin: "",
            strEstado: "S",
            arrConsecutivos: [],
            errores: [],
            currentController: null,
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 2) {
            this.getEdit();
        } else if (intPageVal == 3) {
            this.getSearch();
        }
    },
    methods: {
        syncVigenciaFinal() {
            const ini = parseInt(this.vigenciaIni, 10);
            if (!Number.isNaN(ini) && String(this.vigenciaIni).length === 4) {
                this.vigenciaFin = ini + 3;
            } else if (this.vigenciaIni === "") {
                this.vigenciaFin = "";
            }
        },

        validarFormulario() {
            this.errores = [];
            const ini = parseInt(this.vigenciaIni, 10);
            const fin = parseInt(this.vigenciaFin, 10);

            if (this.vigenciaIni === "" || this.vigenciaFin === "" || Number.isNaN(ini) || Number.isNaN(fin)) {
                Swal.fire("Atención", "Todos los campos marcados con (*) son obligatorios.", "warning");
                return false;
            }
            if (ini < this.minYear || ini > this.maxYear - 3) {
                Swal.fire("Atención", `La vigencia inicial debe estar entre ${this.minYear} y ${this.maxYear - 3}.`, "warning");
                return false;
            }
            if ((fin - ini) !== 3) {
                Swal.fire("Atención", `El periodo de gobierno debe durar exactamente 4 años (${ini} - ${ini + 3}).`, "warning");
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
                text: `Se guardará el periodo de gobierno ${this.vigenciaIni} - ${this.vigenciaFin}.`,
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
                    vigencia_inicial: parseInt(vueObj.vigenciaIni, 10),
                    vigencia_final: parseInt(vueObj.vigenciaFin, 10),
                }));

                vueObj.isLoading = true;
                try {
                    const response = await fetch(base_url + "/Parametrizacion/Planeacion/PeriodosGobierno/guardar", {
                        method: "POST",
                        body: formData,
                    });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (objData.id && vueObj.intConsecutivo == 0) {
                            setTimeout(function () {
                                window.location.href = base_url + "/parametrizacion/planeacion/periodos-gobierno/ver/" + objData.id;
                            }, 1200);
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
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PeriodosGobierno/getBuscar", {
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
                    Swal.fire("Error", "No fue posible consultar los periodos de gobierno.", "error");
                }
            }
        },

        async getEdit() {
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo", codigo);
            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PeriodosGobierno/getDatos", {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();
                this.isLoading = false;
                if (objData.status) {
                    this.intConsecutivo = objData.data.id;
                    this.vigenciaIni = objData.data.vigencia_inicial;
                    this.vigenciaFin = objData.data.vigencia_final;
                    this.strEstado = objData.data.estado;
                    this.arrConsecutivos = objData.consecutivos || [];
                } else if (objData.consecutivo > 0) {
                    window.location.href = base_url + "/parametrizacion/planeacion/periodos-gobierno/ver/" + objData.consecutivo;
                } else {
                    window.location.href = base_url + "/parametrizacion/planeacion/periodos-gobierno/buscar";
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("Error", "No fue posible cargar el periodo de gobierno.", "error");
            }
        },

        async changeStatus(item) {
            const accion = item.estado === "S" ? "inactivar" : "activar";
            const formData = new FormData();
            formData.append("id", item.id);
            formData.append("estado", item.estado);

            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/PeriodosGobierno/changeEstado", {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();
                this.isLoading = false;
                if (objData.status) {
                    item.estado = objData.estado;
                    item.is_status = objData.estado === "S" ? 1 : 0;
                    Swal.fire("Actualizado", objData.msg, "success");
                } else {
                    this.getSearch(this.intPagina);
                    Swal.fire("Atención", objData.msg, "warning");
                }
            } catch (error) {
                this.isLoading = false;
                this.getSearch(this.intPagina);
                Swal.fire("Error", `No se pudo ${accion} el periodo. Intente nuevamente.`, "error");
            }
        },

        getBotones() {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        view(id) {
            window.location.href = base_url + "/parametrizacion/planeacion/periodos-gobierno/ver/" + id;
        },

        nextItem(type) {
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(e => e.id == id);
            if (type === "next" && this.arrConsecutivos[index + 1]) {
                id = this.arrConsecutivos[index + 1].id;
            } else if (type === "prev" && this.arrConsecutivos[index - 1]) {
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href = base_url + "/parametrizacion/planeacion/periodos-gobierno/ver/" + id;
        },
    },
};

Vue.createApp(app).mount("#myapp");
