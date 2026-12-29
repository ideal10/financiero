/**
 * Exógena Tesorería > Columnas 2276: buscar, crear, ver y editar. Data:
 * app/Http/Controllers/Informes/Contabilidad/ColumnasNominaController.php
 * (see docs/es/contabilidad/exogena-tesoreria-formatos.md).
 */
import { permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { exogenaComun, montar } from "./exogena_comun.js";

const urlColumnas = base_url + "/informes/contabilidad/exogena-tesoreria/columnas-2276/";

montar({
    mixins: [exogenaComun(urlColumnas)],
    data() {
        return {
            arrVariables: [],
            arrElegidas: [],
            strVariable: "",
            objForm: { codigo: "", nombre: "" },
        };
    },
    computed: {
        arrDisponibles() {
            const elegidas = new Set(this.arrElegidas.map((variable) => variable.codigo));
            return this.arrVariables.filter((variable) => !elegidas.has(variable.codigo));
        },
        arrEstados() {
            const cantidad = (codigo) => this.arrSituaciones.find((situacion) => situacion.codigo === codigo)?.cantidad ?? 0;
            return [
                { codigo: "", nombre: "Todas", cantidad: cantidad("") },
                { codigo: "completa", nombre: "Activas", cantidad: cantidad("completa") },
                { codigo: "inactiva", nombre: "Inactivas", cantidad: cantidad("inactiva") },
            ];
        },
        requisitos() {
            return [
                { nombre: "Código", listo: /^\d{1,5}$/.test(this.objForm.codigo) },
                { nombre: "Nombre", listo: this.objForm.nombre.trim() !== "" },
            ];
        },
    },
    methods: {
        valores() {
            return [this.objForm.codigo, this.objForm.nombre, ...this.arrElegidas.map((variable) => variable.codigo)];
        },
        datos() {
            return { ...this.objForm, variables: JSON.stringify(this.arrElegidas.map((variable) => variable.codigo)) };
        },
        llenar({ variables, columna }) {
            this.arrVariables = variables;
            if (columna) {
                this.objRegistro = { id: columna.id, code: columna.codigo, name: columna.nombre, active: columna.activa };
                this.objForm = { codigo: columna.codigo, nombre: columna.nombre };
                this.arrElegidas = columna.variables;
            }
        },
        agregar() {
            const elegida = this.arrDisponibles.find((variable) => variable.codigo === this.strVariable);
            if (elegida) {
                this.arrElegidas.push(elegida);
            }
            this.strVariable = "";
        },
        quitar(codigo) {
            this.arrElegidas = this.arrElegidas.filter((variable) => variable.codigo !== codigo);
        },
        async eliminar() {
            if (this.isLoading || !this.isCargado || !(await this.confirmar("¿Eliminar esta columna?", "Se quita con sus variables de pago. Esta acción no se puede deshacer."))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("eliminar", { id: this.strId });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
            permitirSalida();
            window.location.href = urlColumnas + "buscar";
        },
    },
});
