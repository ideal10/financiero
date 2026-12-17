/**
 * Contabilidad > Herramientas > Reflejar documentos > Traslados bancarios.
 * The transfer comes from
 * app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarTrasladosBancariosController.php,
 * which reads and books it through Modules\Contabilidad\Reflejo\TrasladoBancario
 * as the legacy cont-trasladosreflejar.php did.
 */
const urlControlador = base_url + "/Contabilidad/Herramientas/Reflejar/ReflejarTrasladosBancarios";
const urlVer = base_url + "/contabilidad/herramientas/reflejar/traslados-bancarios/ver/";

const app = {
    data() {
        return {
            isLoading: false,
            intTraslado: "",
            objTraslado: null,
            strLetras: "",
            objRango: { min: null, max: null },
            strError: "",
        };
    },
    computed: {
        /** The arrows step one number, within the first and last transfer, as the legacy page did. */
        hasPrevious() {
            return this.objRango.min !== null && Number(this.intTraslado) - 1 >= this.objRango.min;
        },
        hasNext() {
            return this.objRango.max !== null && Number(this.intTraslado) + 1 <= this.objRango.max;
        },
    },
    mounted() {
        this.getDatos(this.$refs.intConsecutivo.value);
    },
    methods: {
        async getDatos(traslado) {
            const formData = new FormData();
            formData.append("traslado", traslado);
            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getDatos", { method: "POST", body: formData });
                const objData = await response.json();
                this.objRango = objData.rango ?? this.objRango;
                if (!objData.status) {
                    this.intTraslado = Number(traslado) || "";
                    this.strError = objData.msg;
                    return;
                }
                this.objTraslado = objData.traslado;
                this.intTraslado = objData.traslado.number;
                this.strLetras = objData.letras;
            } catch (error) {
                this.strError = "No se pudo cargar el traslado.";
            } finally {
                this.isLoading = false;
            }
        },
        goTo(traslado) {
            if (Number(traslado) > 0) {
                window.location.href = urlVer + Number(traslado);
            }
        },
        async reflejar() {
            if (!this.objTraslado) {
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Seguro que quieres reflejar la información?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                confirmButtonColor: "#01CC42",
                denyButtonText: "Cancelar",
                denyButtonColor: "#FF121A",
            });
            if (!confirmacion.isConfirmed) {
                if (confirmacion.isDenied) {
                    Swal.fire({ icon: "info", title: "No se reflejó la información", confirmButtonText: "Continuar", confirmButtonColor: "#FF121A", timer: 2500 });
                }
                return;
            }
            const formData = new FormData();
            formData.append("traslado", this.objTraslado.number);
            // The loader sits above SweetAlert (z-index), so it is hidden before any alert shows.
            this.isLoading = true;
            let objData;
            try {
                const response = await fetch(urlControlador + "/reflejar", { method: "POST", body: formData });
                objData = await response.json();
            } catch (error) {
                objData = { status: false, msg: "No se pudo reflejar el traslado." };
            } finally {
                this.isLoading = false;
            }
            if (objData.status) {
                Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar", confirmButtonColor: "#FF121A", timer: 3000 });
            } else {
                Swal.fire({ icon: "error", title: "Error!", text: objData.msg, confirmButtonText: "Continuar", confirmButtonColor: "#FF121A" });
            }
        },
        /** Opens the PDF in a new tab (POST, as the other modern screens do). */
        pdf() {
            if (!this.objTraslado) {
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "traslado";
            input.value = this.objTraslado.number;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        /** Y-m-d → d/m/Y. */
        formatDate(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? partes[2] + "/" + partes[1] + "/" + partes[0] : fecha;
        },
        /** "$ 1,234.56", with the decimals the legacy page showed. */
        formatMoney(valor, decimales) {
            return "$ " + Number(valor ?? 0).toLocaleString("en-US", { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
