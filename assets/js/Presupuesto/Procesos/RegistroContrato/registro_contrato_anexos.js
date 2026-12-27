/**
 * Registro de contratos: los anexos por etapa, los archivos que esperan a que se
 * guarde el registro y el historial de cada documento. Es un mixin de
 * registro_contrato_formulario.js, que pone arrDocumentos, intId, isEditable e
 * isLoading; las vistas son _anexos.php y _historial.php de
 * Vistas/Presupuesto/Procesos/RegistroContrato/.
 */
import { alerta, fechaDmy, post } from "./registro_contrato_comun.js";

const ETAPAS = { precontractual: "Precontractual", contractual: "Contractual", postcontractual: "Postcontractual" };

/** Los archivos escogidos y sin guardar, por documento. Va fuera de Vue, que no los puede observar. */
const archivosNuevos = new Map();

export const anexos = {
    data() {
        return {
            strEtapa: "precontractual",
            objArchivos: {},
            arrHistorial: {},
            objHistorial: null,
            objPendientes: {},
            objNombresNuevos: {},
            /** Cambia para vaciar los campos de archivo. */
            intArchivos: 0,
            intNuevosArchivos: 0,
        };
    },
    computed: {
        /** Cada etapa con sus documentos, cuántos tienen archivo y cuántos archivos faltan por guardar. */
        etapas() {
            // archivosNuevos no avisa sus cambios: intNuevosArchivos sí.
            const hayNuevos = this.intNuevosArchivos > 0;
            return Object.entries(ETAPAS).map(([codigo, nombre]) => {
                const documentos = this.arrDocumentos.filter((documento) => documento.stage === codigo);
                const conArchivo = documentos.filter((documento) => this.objArchivos[documento.key]?.length).length;
                const nuevos = hayNuevos ? documentos.reduce((suma, documento) => suma + (archivosNuevos.has(documento.key) ? 1 : 0) + (this.objPendientes[documento.key]?.length ?? 0), 0) : 0;
                return { codigo, nombre, documentos, conArchivo, nuevos, resumen: conArchivo + " de " + documentos.length + " documentos" };
            });
        },
        intConArchivo() {
            return this.etapas.reduce((suma, etapa) => suma + etapa.conArchivo, 0);
        },
    },
    methods: {
        /** Los archivos vigentes de un documento: todos si admite varios; si no, el último. */
        archivosDe(documento) {
            const archivos = this.objArchivos[documento.key] ?? [];
            return documento.many ? archivos : archivos.slice(0, 1);
        },

        elegirArchivo(clave, evento) {
            const archivo = evento.target.files?.[0];
            if (archivo) {
                archivosNuevos.set(clave, archivo);
            } else {
                archivosNuevos.delete(clave);
            }
            this.contarArchivos();
        },

        /** Deja en la lista el archivo escogido, con su nombre, de un documento que admite varios. */
        agregarPendiente(clave) {
            const referencia = this.$refs["archivo_" + clave];
            const input = Array.isArray(referencia) ? referencia[0] : referencia;
            const archivo = input?.files?.[0];
            const nombre = String(this.objNombresNuevos[clave] ?? "").trim();
            if (nombre === "" || !archivo) {
                alerta("Escriba el nombre del documento y escoja el archivo PDF.", "warning");
                return;
            }
            if (!archivo.name.toLowerCase().endsWith(".pdf")) {
                alerta("El archivo debe ser un PDF.", "warning");
                return;
            }
            this.objPendientes[clave] = [...(this.objPendientes[clave] ?? []), { name: nombre, file: Vue.markRaw(archivo) }];
            this.objNombresNuevos[clave] = "";
            input.value = "";
            this.contarArchivos();
        },

        quitarPendiente(clave, index) {
            this.objPendientes[clave].splice(index, 1);
            this.contarArchivos();
        },

        /** d/m/Y H:i de una fecha guardada, con hora o sin ella. */
        fechaHora(valor) {
            if (!valor) {
                return "—";
            }
            const [fecha, hora] = String(valor).split(" ");
            return fechaDmy(fecha) + (hora ? " " + hora.slice(0, 5) : "");
        },

        /**
         * Elimina o restaura un archivo guardado, después de confirmar. Tiene
         * efecto de una vez, no al guardar; lo eliminado queda en el historial.
         */
        async cambiarArchivo(accion, documento, archivo) {
            if (!this.isEditable || !this.intId) {
                return;
            }
            const eliminar = accion === "eliminar";
            const confirmacion = await Swal.fire({
                icon: eliminar ? "warning" : "question",
                title: eliminar ? "¿Eliminar el archivo?" : "¿Restaurar el archivo?",
                text: documento.label + ": " + archivo.name + (eliminar ? ". Podrá restaurarlo desde el historial." : "."),
                showCancelButton: true,
                confirmButtonColor: eliminar ? "#d33" : undefined,
                confirmButtonText: eliminar ? "Sí, eliminar" : "Sí, restaurar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post(eliminar ? "eliminar-archivo" : "restaurar-archivo", { id: this.intId, file: archivo.file });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            this.objArchivos = objData.documentos;
            this.arrHistorial = objData.historial;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
        },

        contarArchivos() {
            this.intNuevosArchivos = archivosNuevos.size + Object.values(this.objPendientes).reduce((suma, lista) => suma + lista.length, 0);
        },

        limpiarArchivos() {
            archivosNuevos.clear();
            this.objPendientes = {};
            this.objNombresNuevos = {};
            this.intNuevosArchivos = 0;
            this.intArchivos++;
        },

        /** Agrega los archivos sin guardar a lo que se envía. */
        adjuntarArchivos(formData) {
            archivosNuevos.forEach((archivo, clave) => formData.append(clave, archivo));
            Object.entries(this.objPendientes).forEach(([clave, lista]) => lista.forEach((pendiente) => {
                formData.append(clave + "[]", pendiente.file);
                formData.append(clave + "_names[]", pendiente.name);
            }));
        },
    },
};
