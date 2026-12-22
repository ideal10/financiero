import Button from "../../Components/button.js";

const app = {
    components: {
        "app-button": Button,
    },
    data() {
        return {
            isLoading: false,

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
            intPdtFiltro: "",
            strBuscar: "",
            strEstadoFiltro: "S",

            // Formulario
            intConsecutivo: 0,
            strEstado: "S",
            pdtId: "",
            nombreEje: "",
            descripcion: "",
            nivelPrioridad: "",
            color: "#255290",
            planes: [],
            arrConsecutivos: [],
            errores: [],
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
            this.getDatosIniciales();
            this.getSearch();
        }
    },
    methods: {
        async getDatosIniciales() {
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/LineasEstrategicas/getDatosIniciales");
                const objData = await response.json();
                this.planes = objData.planes || [];
            } catch (error) {
                Swal.fire("Error", "No fue posible cargar los planes de desarrollo.", "error");
            }
        },

        validarFormulario() {
            this.errores = [];
            if (!this.pdtId || !this.nombreEje.trim() || !this.descripcion.trim() || !this.nivelPrioridad || !this.color) {
                Swal.fire("Atención", "Todos los campos marcados con (*) son obligatorios.", "warning");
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
                    pdt_id: vueObj.pdtId,
                    nombre: vueObj.nombreEje,
                    descripcion: vueObj.descripcion,
                    prioridad: vueObj.nivelPrioridad,
                    color: vueObj.color,
                }));

                vueObj.isLoading = true;
                try {
                    const response = await fetch(base_url + "/Parametrizacion/Planeacion/LineasEstrategicas/guardar", {
                        method: "POST",
                        body: formData,
                    });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (objData.id && vueObj.intConsecutivo == 0) {
                            setTimeout(function () {
                                window.location.href = base_url + "/parametrizacion/planeacion/lineas-estrategicas/ver/" + objData.id;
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
            formData.append("pdt_id", this.intPdtFiltro);
            formData.append("buscar", this.strBuscar);
            formData.append("estado", this.strEstadoFiltro);
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);

            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/LineasEstrategicas/getBuscar", {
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
                    Swal.fire("Error", "No fue posible consultar las líneas estratégicas.", "error");
                }
            }
        },

        async getEdit() {
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo", codigo);

            this.isLoading = true;
            try {
                const response = await fetch(base_url + "/Parametrizacion/Planeacion/LineasEstrategicas/getDatos", {
                    method: "POST",
                    body: formData,
                });
                const objData = await response.json();
                this.isLoading = false;

                if (objData.status) {
                    const data = objData.data;
                    this.intConsecutivo = data.id;
                    this.strEstado = data.estado;
                    this.pdtId = data.pdt_id;
                    this.nombreEje = data.nombre;
                    this.descripcion = data.descripcion;
                    this.nivelPrioridad = data.prioridad;
                    this.color = data.color_representativo || "#255290";
                    this.planes = objData.planes || [];
                    this.arrConsecutivos = objData.consecutivos || [];
                } else if (objData.consecutivo > 0) {
                    window.location.href = base_url + "/parametrizacion/planeacion/lineas-estrategicas/ver/" + objData.consecutivo;
                } else {
                    window.location.href = base_url + "/parametrizacion/planeacion/lineas-estrategicas/buscar";
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("Error", "No fue posible cargar la línea estratégica.", "error");
            }
        },

        delEje(id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Desea inactivar esta línea estratégica?",
                text: "Solo podrá inactivarse si no está asociada a planes indicativos activos.",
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
                    const response = await fetch(base_url + "/Parametrizacion/Planeacion/LineasEstrategicas/eliminar", {
                        method: "POST",
                        body: formData,
                    });
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Inactivada", objData.msg, "success");
                        vueObj.getSearch(vueObj.intPagina);
                    } else {
                        Swal.fire("Atención", objData.msg, "warning");
                    }
                } catch (error) {
                    vueObj.isLoading = false;
                    Swal.fire("Error", "Ocurrió un error al inactivar la línea estratégica.", "error");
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
            window.location.href = base_url + "/parametrizacion/planeacion/lineas-estrategicas/ver/" + id;
        },

        nextItem(type) {
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(e => e.id == id);
            if (type === "next" && this.arrConsecutivos[index + 1]) {
                id = this.arrConsecutivos[index + 1].id;
            } else if (type === "prev" && this.arrConsecutivos[index - 1]) {
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href = base_url + "/parametrizacion/planeacion/lineas-estrategicas/ver/" + id;
        },
    },
};

Vue.createApp(app).mount("#myapp");
