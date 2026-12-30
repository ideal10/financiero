/**
 * Lo que comparten Medios de Pago (medios_pago.js) y Cuentas Bancarias
 * (cuentas_bancarias.js), además del listado: pasar de una página a otra,
 * guardar y activar o desactivar. Va como mixin;
 * cada pantalla pone `datosGuardar()` y `textoEstado(fila, isActivar)`.
 */
import { permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { dinero } from "../../Tesoreria/Ingresos/ingreso_comun.js";
import { BUSCAR, CREAR, EDITAR, pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { listadoParametrizacion } from "../../Tesoreria/listado_parametrizacion.js";
import { vacio, ventanaCuentasContables } from "../cuentas_contables.js";

export { vacio };

/**
 * @param {string} urlBase la URL de la pantalla, terminada en "/"
 * @param {string[]} filtros los propios de Buscar (listadoParametrizacion)
 */
export const catalogoComun = (urlBase, filtros) => ({
    mixins: [pantallaComun(urlBase), listadoParametrizacion(urlBase, filtros), ventanaCuentasContables],
    data() {
        return {
            intPagina: 0,
            objAdvertencias: { errores: [], avisos: [] },
        };
    },
    mounted() {
        this.intPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intPagina === BUSCAR) {
            this.iniciarBusqueda();
        } else {
            this.cargar(this.intPagina === CREAR ? "" : this.$refs.strCodigo.value);
        }
    },
    methods: {
        pesos: (valor) => (valor < 0 ? "-$" : "$") + dinero(Math.abs(valor)),

        fechaCorta: (fecha) => fecha.split("-").reverse().join("/"),

        /** Las flechas de Editar siguen en Editar; lo demás abre Ver. */
        abrir(codigo) {
            window.location.href = urlBase + (this.intPagina === EDITAR ? "editar/" : "ver/") + encodeURIComponent(codigo);
        },

        abrirEditar(codigo) {
            window.location.href = urlBase + "editar/" + encodeURIComponent(codigo);
        },

        // ---------- Guardar ----------

        async save() {
            if (this.isLoading || !(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", { codigo: this.strCodigo, ...this.datosGuardar() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await this.avisarHecho(objData.msg);
            permitirSalida();
            window.location.href = urlBase + "ver/" + encodeURIComponent(objData.codigo);
        },

        avisarHecho(titulo) {
            return Swal.fire({ icon: "success", title: titulo, showConfirmButton: false, timer: 1500 });
        },

        /** Desde Buscar (una fila) o desde Ver (lo guardado). */
        async cambiarEstado(fila) {
            if (this.isLoading) {
                return;
            }
            const isActivar = !fila.active;
            if (!(await this.confirmar(isActivar ? "¿Activar?" : "¿Desactivar?", this.textoEstado(fila, isActivar)))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { codigo: fila.code, estado: isActivar ? "S" : "N" });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            fila.active = isActivar;
            this.quitarAnomaliaAusente();
            this.avisarHecho(objData.msg);
        },
    },
});
