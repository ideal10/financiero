/**
 * Registro de contratos: los items libres o los artículos de almacén del
 * contrato, y la carga de artículos desde la plantilla de Excel. Es un mixin de
 * registro_contrato_formulario.js, que pone objForm e isLoading; las vistas son
 * _items.php y _lista_items.php de Vistas/Presupuesto/Procesos/RegistroContrato/.
 */
import { enMiles, parseNumber } from "../SolicitudCdp/solicitud_cdp_comun.js";
import { alerta, enviarFormulario, post } from "./registro_contrato_comun.js";

const itemVacio = () => ({ description: "", unit: "", quantity: "", unitValue: "" });
const articuloVacio = () => ({ article_code: "", ...itemVacio() });

export const items = {
    data() {
        return { objItem: itemVacio(), objArticulo: articuloVacio() };
    },
    computed: {
        isAlmacen() {
            return this.objForm.goesToWarehouse === "S";
        },
        /** La lista que se guarda: los artículos si ingresa al almacén, si no los items. */
        listaItems() {
            return this.isAlmacen ? this.objForm.articles : this.objForm.items;
        },
        /** La línea que se está escribiendo. */
        objNueva() {
            return this.isAlmacen ? this.objArticulo : this.objItem;
        },
        /** Si se empezó a escribir una línea y no se agregó: no se guardaría. */
        isLineaSinAgregar() {
            const { description, quantity, unitValue } = this.objNueva;
            return [description, quantity, unitValue].some((valor) => valor.trim() !== "");
        },
    },
    methods: {
        escribirValorItem(evento) {
            this.objNueva.unitValue = enMiles(evento);
        },

        /** El total de una línea guardada (las de la pantalla anterior conservan sus centavos) o cantidad × valor unitario. */
        subtotal(linea) {
            if (typeof linea.total === "number") {
                return linea.total;
            }
            return Math.round((Number(linea.quantity) || 0) * parseNumber(linea.unitValue ?? linea.unit_value) * 100) / 100;
        },

        total(lineas) {
            return lineas.reduce((suma, linea) => suma + this.subtotal(linea), 0);
        },

        agregarItem() {
            const linea = this.objNueva;
            const completo = linea.description.trim() !== "" && linea.unit.trim() !== "" && (!this.isAlmacen || linea.article_code !== "");
            if (!completo || linea.quantity.trim() === "" || linea.unitValue === "" || isNaN(Number(linea.quantity))) {
                alerta("Todos los campos con (*) son obligatorios" + (this.isAlmacen ? ", para agregar un artículo" : ""), "warning");
                return;
            }
            if (this.subtotal(linea) <= 0) {
                alerta("El valor subtotal debe ser mayor a 0 para poder agregar el item", "warning");
                return;
            }
            this.listaItems.push({
                description: linea.description.trim(),
                unit: this.isAlmacen ? linea.unit : linea.unit.trim().toUpperCase(),
                quantity: Number(linea.quantity),
                unit_value: parseNumber(linea.unitValue),
                article_code: this.isAlmacen ? linea.article_code : null,
            });
            Object.assign(linea, this.isAlmacen ? articuloVacio() : itemVacio());
        },

        // ---------- Plantilla de Excel ----------

        descargarPlantilla() {
            enviarFormulario("plantilla-inventario", {});
        },

        async cargarPlantilla() {
            const archivo = this.$refs.plantilla?.files?.[0];
            if (!archivo) {
                alerta("Debe subir la plantilla.");
                return;
            }
            if (!archivo.name.toLowerCase().endsWith(".xlsx")) {
                alerta("El archivo es incorrecto; por favor, utiliza nuestra plantilla.");
                return;
            }
            const formData = new FormData();
            formData.append("file", archivo);
            this.isLoading = true;
            const objData = await post("cargar-inventario", formData);
            this.isLoading = false;
            if (!objData.status) {
                const filas = (objData.errores ?? []).map((fila) => "Fila " + fila.row + ": " + fila.errors.join(" ")).join("\n");
                Swal.fire({ icon: "error", title: objData.msg, text: filas, confirmButtonText: "Continuar", customClass: { htmlContainer: "text-left" } });
                return;
            }
            this.objForm.articles = objData.data;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
        },
    },
};
