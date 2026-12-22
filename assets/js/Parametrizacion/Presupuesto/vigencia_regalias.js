/**
 * Parametrización > Presupuesto > Vigencia Regalias: crear y activar bienios.
 * Datos y reglas: VigenciaRegaliasController y
 * docs/es/presupuesto/vigencia-regalias.md.
 */
const urlBase = `${base_url}/parametrizacion/presupuesto/vigencia-regalias/`;
const PRIMER_ANO = 2013;

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            arrVigencias: [],
            strInicial: "",
            strError: "",
        };
    },
    computed: {
        strFinal() {
            return /^\d{4}$/.test(String(this.strInicial)) ? String(Number(this.strInicial) + 1) : "";
        },
        strActiva() {
            return this.arrVigencias.filter((vigencia) => vigencia.activa).map(this.nombre).join(", ");
        },
    },
    mounted() {
        this.getDatos();
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([campo, valor]) => formData.append(campo, valor));
            this.isLoading = true;
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            } finally {
                this.isLoading = false;
            }
        },

        async getDatos() {
            const objData = await this.post("getDatos");
            this.isCargado = true;
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.arrVigencias = objData.data;
            // Propone el bienio que sigue al último registrado.
            const ultimo = Math.max(PRIMER_ANO - 1, ...this.arrVigencias.map((vigencia) => Number(vigencia.final) || 0));
            this.strInicial = String(ultimo % 2 === 0 ? ultimo + 1 : ultimo + 2);
            this.strError = "";
        },

        nombre(vigencia) {
            return `${vigencia.inicial} - ${vigencia.final}`;
        },

        async confirmar(titulo) {
            const result = await Swal.fire({
                icon: "warning",
                title: titulo,
                text: this.strActiva ? `La ${this.strActiva} queda inactiva.` : "",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            return result.isConfirmed;
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            if (this.strFinal === "") {
                this.strError = "Escriba el año inicial, de cuatro cifras.";
                return;
            }
            if (!(await this.confirmar(`¿Está seguro de crear la vigencia ${this.strInicial} - ${this.strFinal}?`))) {
                return;
            }
            const objData = await this.post("guardar", { inicial: this.strInicial });
            if (!objData.status) {
                this.strError = objData.msg;
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            await this.getDatos();
            Swal.fire("Guardado", objData.msg, "success");
        },

        async activar(vigencia) {
            if (!(await this.confirmar(`¿Está seguro de activar la vigencia ${this.nombre(vigencia)}?`))) {
                return;
            }
            const objData = await this.post("activar", { inicial: vigencia.inicial, final: vigencia.final });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            await this.getDatos();
            Swal.fire("Guardado", objData.msg, "success");
        },
    },
};

Vue.createApp(app).mount("#myapp");
