/**
 * Contabilidad > Herramientas > Reflejar documentos > Recibos de caja.
 * The receipt comes from
 * app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarReciboCajaController.php,
 * which reads and books it through Modules\Contabilidad\Reflejo\ReciboCaja
 * as the legacy cont-recibocaja-reflejar.php did.
 */
const urlControlador = base_url + "/Contabilidad/Herramientas/Reflejar/ReflejarReciboCaja";
const urlVer = base_url + "/contabilidad/herramientas/reflejar/recibo-caja/ver/";

const app = {
    data() {
        return {
            isLoading: false,
            intRecibo: "",
            objRecibo: null,
            strLetras: "",
            intAnterior: null,
            intSiguiente: null,
            strError: "",
        };
    },
    computed: {
        /** The arrows go to the receipt before or after that exists, over the gaps in the numbering. */
        hasPrevious() {
            return this.intAnterior !== null;
        },
        hasNext() {
            return this.intSiguiente !== null;
        },
    },
    mounted() {
        this.getDatos(this.$refs.intConsecutivo.value);
    },
    methods: {
        async getDatos(recibo) {
            const formData = new FormData();
            formData.append("recibo", recibo);
            this.isLoading = true;
            try {
                const response = await fetch(urlControlador + "/getDatos", { method: "POST", body: formData });
                const objData = await response.json();
                this.intAnterior = objData.anterior ?? null;
                this.intSiguiente = objData.siguiente ?? null;
                if (!objData.status) {
                    this.intRecibo = Number(recibo) || "";
                    this.strError = objData.msg;
                    return;
                }
                this.objRecibo = objData.recibo;
                this.intRecibo = objData.recibo.number;
                this.strLetras = objData.letras;
            } catch (error) {
                this.strError = "No se pudo cargar el recibo.";
            } finally {
                this.isLoading = false;
            }
        },
        goTo(recibo) {
            if (Number(recibo) > 0) {
                window.location.href = urlVer + Number(recibo);
            }
        },
        async reflejar() {
            if (!this.objRecibo) {
                return;
            }
            if (this.objRecibo.missing_data) {
                Swal.fire({ icon: "error", title: "Error!", text: "Faltan datos para poder reflejar", confirmButtonText: "Continuar", confirmButtonColor: "#FF121A", timer: 2500 });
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
            formData.append("recibo", this.objRecibo.number);
            // The loader sits above SweetAlert (z-index), so it is hidden before any alert shows.
            this.isLoading = true;
            let objData;
            try {
                const response = await fetch(urlControlador + "/reflejar", { method: "POST", body: formData });
                objData = await response.json();
            } catch (error) {
                objData = { status: false, msg: "No se pudo reflejar el recibo." };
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
            if (!this.objRecibo) {
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "recibo";
            input.value = this.objRecibo.number;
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
        /** "$ 1.234,56", as the legacy page showed the detail. */
        formatMoney(valor) {
            const [entero, decimales] = Number(valor ?? 0).toFixed(2).split(".");
            return "$ " + entero.replace(/\B(?=(\d{3})+(?!\d))/g, ".") + "," + decimales;
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
