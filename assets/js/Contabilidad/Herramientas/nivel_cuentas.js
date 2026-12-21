/**
 * Contabilidad > Herramientas > Nivel de cuentas. The levels come from
 * app/Http/Controllers/Contabilidad/Herramientas/NivelCuentasController.php, which reads and
 * saves them through Modules\Contabilidad\CatalogoCuentas. As on the legacy
 * cont-nivelcuentas.php, a level is added at the end, only the last one can
 * be removed, the positions add up the digits and saving replaces them all.
 */
import { EstadoFormulario, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Contabilidad/Herramientas/NivelCuentas";

/** A key for each row, also for those not saved yet. */
let siguienteClave = 1;

/** What the server saves, to tell whether the screen has unsaved changes. */
const huellaNiveles = (niveles) => huella(niveles.map((nivel) => String(nivel.digits).trim()));

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            isPuedeGuardar: false,
            /** Whether a save was tried, so a new empty row is not marked before that. */
            isIntentoGuardar: false,
            arrNiveles: [],
            strGuardado: huellaNiveles([]),
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.isPuedeGuardar && huellaNiveles(this.arrNiveles) !== this.strGuardado;
        },
        /** Each level's code length: its digits plus those of the levels above it. */
        arrPosiciones() {
            let acumulado = 0;
            return this.arrNiveles.map((nivel) => {
                acumulado += parseInt(nivel.digits, 10) || 0;
                return acumulado;
            });
        },
    },
    mounted() {
        this.getDatos();
        protegerSalida(() => this.hayCambios);
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },
        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },
        /** Shows the levels as the server answered them. */
        mostrar(niveles) {
            this.arrNiveles = niveles.map((nivel) => ({ key: siguienteClave++, digits: String(nivel.digits) }));
            this.strGuardado = huellaNiveles(this.arrNiveles);
            this.isIntentoGuardar = false;
        },
        async getDatos() {
            this.isLoading = true;
            const objData = await this.post("getDatos");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isPuedeGuardar = objData.puede_guardar;
            this.mostrar(objData.niveles);
            this.isCargado = true;
        },
        errorNivel(nivel) {
            if (!this.isIntentoGuardar) {
                return "";
            }
            return (parseInt(nivel.digits, 10) || 0) < 1 ? "Debe tener al menos un dígito." : "";
        },
        /** A new level goes at the end; its digits get the focus. */
        agregarNivel() {
            const nivel = { key: siguienteClave++, digits: "" };
            this.arrNiveles.push(nivel);
            this.$nextTick(() => {
                const campo = this.$refs["digitos" + nivel.key];
                (Array.isArray(campo) ? campo[0] : campo)?.focus();
            });
        },
        async quitarNivel() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Quitar el nivel " + this.arrNiveles.length + "?",
                text: "Se quita al guardar.",
                showDenyButton: true,
                confirmButtonText: "Quitar",
                denyButtonText: "Cancelar",
            });
            if (result.isConfirmed) {
                this.arrNiveles.pop();
            }
        },
        async save() {
            if (!this.isPuedeGuardar || this.isLoading) {
                return;
            }
            this.isIntentoGuardar = true;
            if (!this.arrNiveles.length) {
                this.alerta("Agregue al menos un nivel.");
                return;
            }
            if (this.arrNiveles.some((nivel) => this.errorNivel(nivel))) {
                this.alerta("Revise los niveles marcados en rojo.");
                return;
            }
            if (!this.hayCambios) {
                this.alerta("No hay cambios por guardar.", "info");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Está seguro de guardar?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                niveles: JSON.stringify(this.arrNiveles.map((nivel) => String(nivel.digits).trim())),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.mostrar(objData.niveles);
            Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar", timer: 2500 });
        },
    },
};
const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
