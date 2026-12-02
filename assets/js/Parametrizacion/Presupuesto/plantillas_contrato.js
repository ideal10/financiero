const urlControlador = base_url + "/Parametrizacion/Presupuesto/PlantillasContrato";

const app = {
    data() {
        return {
            isLoading: false,
            arrPlantillas: [],
            intTamanoMaximo: 0,
            plantillaSeleccionada: null,
        };
    },
    mounted() {
        this.getData();
    },
    methods: {
        async getData() {
            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getData");
                const objData = await response.json();
                this.arrPlantillas = objData.plantillas;
                this.intTamanoMaximo = objData.tamano_maximo;
            } catch (error) {
                Swal.fire("Error", "No se pudieron cargar las plantillas.", "error");
            } finally {
                this.isLoading = false;
            }
        },

        selectFile(plantilla) {
            this.plantillaSeleccionada = plantilla;
            this.$refs.archivo.value = "";
            this.$refs.archivo.click();
        },

        async save(event) {
            const archivo = event.target.files[0];
            const plantilla = this.plantillaSeleccionada;
            if (!archivo || !plantilla) {
                return;
            }
            if (!archivo.name.toLowerCase().endsWith(".docx")) {
                Swal.fire("Atención!", "La plantilla debe ser un documento de Word (.docx).", "warning");
                return;
            }
            if (archivo.size > this.intTamanoMaximo) {
                Swal.fire("Atención!", "La plantilla no puede superar los 10 MB.", "warning");
                return;
            }
            if (plantilla.stored) {
                const confirmacion = await Swal.fire({
                    title: "¿Reemplazar la plantilla?",
                    text: "Se reemplazará la plantilla \"" + plantilla.label + "\" que tiene cargada la entidad.",
                    icon: "question",
                    showCancelButton: true,
                    confirmButtonText: "Sí, reemplazar",
                    cancelButtonText: "Cancelar",
                });
                if (!confirmacion.isConfirmed) {
                    return;
                }
            }

            const formData = new FormData();
            formData.append("plantilla", plantilla.key);
            formData.append("archivo", archivo);
            await this.send("/save", formData);
        },

        async remove(plantilla) {
            const confirmacion = await Swal.fire({
                title: "¿Eliminar la plantilla?",
                text: "Sin la plantilla \"" + plantilla.label + "\" no se podrá generar ese documento.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            const formData = new FormData();
            formData.append("plantilla", plantilla.key);
            await this.send("/delete", formData);
        },

        async send(metodo, formData) {
            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (objData.status) {
                    Swal.fire("Listo", objData.msg, "success");
                } else {
                    Swal.fire("Error", objData.msg, "error");
                }
            } catch (error) {
                Swal.fire("Error", "Ha ocurrido un error, intente de nuevo.", "error");
            } finally {
                this.isLoading = false;
            }
            await this.getData();
        },

        formatDate(timestamp) {
            if (!timestamp) {
                return "-";
            }
            return new Date(timestamp * 1000).toLocaleString("es-CO", { dateStyle: "short", timeStyle: "short" });
        },

        formatSize(bytes) {
            if (!bytes) {
                return "-";
            }
            return bytes < 1024 * 1024
                ? (bytes / 1024).toFixed(0) + " KB"
                : (bytes / (1024 * 1024)).toFixed(1) + " MB";
        },
    },
};

Vue.createApp(app).mount("#myapp");
