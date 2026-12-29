/**
 * What the lists and forms of the exogenous information share: which page it
 * is, loading the record, saving it and turning it on or off. Goes as a mixin
 * with pantallaComun and listadoParametrizacion; the screen brings llenar(),
 * valores(), datos() and requisitos.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { listadoParametrizacion } from "../../Tesoreria/listado_parametrizacion.js";
import { BUSCAR, CREAR, pantallaComun } from "../../Tesoreria/pantalla_comun.js";

export const urlExogena = base_url + "/informes/contabilidad/informacion-exogena/";

/**
 * @param {string} urlBase the screen's URL, ending in "/"
 * @param {string} clave the field that names the record in the requests
 */
export const exogenaComun = (urlBase, clave = "id") => ({
    mixins: [pantallaComun(urlBase), listadoParametrizacion(urlBase)],
    data() {
        return {
            strId: "",
            isEditable: false,
            objRegistro: { active: true, used: false },
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.isEditable && huella(this.valores()) !== this.strGuardado;
        },
    },
    mounted() {
        const intPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (intPagina === BUSCAR) {
            this.iniciarBusqueda();
            return;
        }
        this.isEditable = intPagina === CREAR || this.$refs.puedeEditar.value === "1";
        this.strId = intPagina === CREAR ? "" : this.$refs.intConsecutivo.value;
        this.cargar();
    },
    methods: {
        fechaCorta: (fecha) => (fecha ? fecha.split("-").reverse().join("/") : ""),

        /** The record is seen and edited in the same page. */
        abrir(id) {
            window.location.href = urlBase + "ver/" + encodeURIComponent(id);
        },

        async cargar() {
            const objData = await this.post("datos", { [clave]: this.strId });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objVecinos = objData.vecinos ?? this.objVecinos;
            this.llenar(objData);
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        async save() {
            if (this.isLoading || !this.isCargado || !(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(this.strId ? "actualizar" : "guardar", { [clave]: this.strId, ...this.datos() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
            permitirSalida();
            this.abrir(objData.id);
        },

        /** @param {{id: number, name: string, active: boolean}} registro a row of Buscar or the open one */
        async cambiarEstado(registro) {
            if (this.isLoading) {
                return;
            }
            const isActivar = !registro.active;
            const efecto = isActivar ? "Se volverá a ofrecer en las configuraciones nuevas." : "Deja de ofrecerse en las configuraciones nuevas; las guardadas no cambian.";
            if (!(await this.confirmar(isActivar ? "¿Activar este registro?" : "¿Desactivar este registro?", `${registro.name ?? ""}. ${efecto}`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { id: registro.id, estado: isActivar ? "S" : "N" });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            registro.active = isActivar;
            Swal.fire({ icon: "success", title: isActivar ? "Activado" : "Desactivado", showConfirmButton: false, timer: 1500 });
        },
    },
});

export function montar(app) {
    const App = Vue.createApp(app);
    App.component("estado-formulario", EstadoFormulario);
    App.mount("#myapp");
}
