/**
 * Lo que comparten los formularios de plan indicativo, banco de proyectos e
 * inscripción: el estado (cambios sin guardar), la lista de lo que hace falta
 * para guardar y los paneles que se pliegan. Es un mixin de Vue; la pantalla
 * pone en computed:
 *
 * - formulario: lo que el usuario puede cambiar.
 * - requisitos: lista de { nombre, listo }; el servidor lo revisa de nuevo.
 * - pendiente (opcional): el texto de lo escrito que todavía no se agregó.
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** El código que se escribió, con su prefijo o sin él; 0 si no es un número. */
export function idEscrito(texto, prefijo = "") {
    const escrito = String(texto).trim().toUpperCase();
    const numero = prefijo !== "" && escrito.startsWith(prefijo) ? escrito.slice(prefijo.length) : escrito;
    return /^\d+$/.test(numero) ? Number(numero) : 0;
}

export const formularioPlaneacion = {
    components: { "estado-formulario": EstadoFormulario },
    data() {
        return { strNumero: "", strGuardado: "", strEstadoGuardado: "", isCargado: false, arrAbiertos: [] };
    },
    computed: {
        hayCambios() {
            return this.strGuardado !== "" && huella(this.formulario) !== this.strGuardado;
        },
        /** El lugar del registro abierto entre los demás, para < y >. */
        intLugar() {
            return this.arrConsecutivos.findIndex((registro) => registro.id == this.intConsecutivo);
        },
        hayAnterior() {
            return this.intLugar > 0;
        },
        haySiguiente() {
            return this.intLugar >= 0 && this.intLugar < this.arrConsecutivos.length - 1;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
    },
    methods: {
        permitirSalida,

        marcarGuardado() {
            this.strGuardado = huella(this.formulario);
            this.strEstadoGuardado = this.intEstado ?? this.strEstado;
            this.strNumero = String(this.intConsecutivo);
            this.isCargado = true;
        },

        /** Abre el código escrito entre las flechas; si no se puede, vuelve a mostrar el actual. */
        async irAlNumero() {
            const escrito = this.strNumero.trim();
            const id = idEscrito(escrito);
            this.strNumero = String(this.intConsecutivo);
            if (escrito === "" || id == this.intConsecutivo) {
                return;
            }
            if (!this.arrConsecutivos.some((registro) => registro.id == id)) {
                Swal.fire(`No se pudo abrir ${escrito}`, "No existe un registro con ese código.", "warning");
                return;
            }
            if (await confirmarDescartar(this.hayCambios)) {
                permitirSalida();
                this.view(id);
            }
        },

        /** Avisa lo que falta; true si se puede guardar. */
        estaCompleto() {
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                Swal.fire("Falta información", faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
            }
            return this.isCargado && faltantes.length === 0;
        },

        async confirmarQuitar(titulo, texto = "") {
            const respuesta = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí, quitar", cancelButtonText: "No, cancelar" });
            return respuesta.isConfirmed;
        },

        /** Anula o inactiva el registro abierto, si el usuario lo confirma, y lo vuelve a abrir. */
        async anularRegistro(controlador, id, titulo, texto) {
            const respuesta = await Swal.fire({ icon: "warning", title: titulo, text: this.hayCambios ? `${texto} Los cambios sin guardar se perderán.` : texto, showCancelButton: true, confirmButtonText: "Sí, continuar", cancelButtonText: "No, cancelar" });
            if (!respuesta.isConfirmed) {
                return;
            }
            const formData = new FormData();
            formData.append("id", id);
            let objData;
            try {
                const response = await fetch(`${base_url}/Planeacion/Procesos/${controlador}/changeEstado`, { method: "POST", body: formData });
                objData = await response.json();
            } catch (error) {
                objData = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            if (!objData.status) {
                Swal.fire("No se pudo cambiar el estado", objData.msg, "error");
                return;
            }
            permitirSalida();
            await Swal.fire("Guardado", objData.msg, "success");
            this.view(id);
        },

        estaAbierto(codigo) {
            return this.arrAbiertos.includes(codigo);
        },

        alternar(codigo) {
            this.arrAbiertos = this.estaAbierto(codigo) ? this.arrAbiertos.filter((abierto) => abierto !== codigo) : [...this.arrAbiertos, codigo];
        },
    },
};
