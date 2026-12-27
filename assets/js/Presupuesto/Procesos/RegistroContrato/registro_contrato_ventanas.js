/**
 * Registro de contratos: las ventanas donde se escogen el CDP, el registro
 * principal, el artículo y la cuenta del contratista, y lo que cada elección
 * copia al formulario. Es un mixin de registro_contrato_formulario.js, que pone
 * objForm, objArticulo, strValor, strHoy, arrAreas, intId e isLoading; la
 * vista es Vistas/Presupuesto/Procesos/RegistroContrato/_ventanas.php.
 */
import { alerta, botones, enTexto, post, urlBase } from "./registro_contrato_comun.js";

/** Las filas por página de cada ventana. */
const POR_PAGINA = 25;

/** Lo que dice el plan de adquisiciones de un CDP que no lo necesita. */
export const NO_APLICA = "NO APLICA";

export const ventanas = {
    data() {
        return {
            strModal: "",
            urlTerceros: urlBase + "terceros",
            strBuscarModal: "",
            strUnspsc: "",
            arrModal: [],
            intPaginaModal: 1,
            intPaginasModal: 1,
            intTotalModal: 0,
            objFiltroCdp: { area: 0, dateFrom: "", dateTo: "", number: "" },
            pausa: null,
        };
    },
    computed: {
        tituloModal() {
            return {
                cdp: "Buscar certificados de disponibilidad presupuestal (CDP)",
                principal: "Buscar registros de contratos (vigencia " + this.objForm.date.slice(0, 4) + ")",
                articulo: "Listado de artículos de almacén",
                banco: "Cuentas bancarias del tercero",
            }[this.strModal] ?? "";
        },
        mensajeModalVacio() {
            return {
                cdp: "No hay CDP sin registro de contrato con esos filtros.",
                principal: "No hay registros de contratos en la vigencia.",
                articulo: "No hay artículos con esa búsqueda.",
                banco: "El tercero no tiene cuentas bancarias registradas.",
            }[this.strModal] ?? "";
        },
    },
    methods: {
        botones,

        buscarConPausa(buscar) {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => buscar(1), 300);
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.intPaginaModal = 1;
            this.intPaginasModal = 1;
            this.intTotalModal = 0;
        },

        paginaModal(pagina) {
            ({ cdp: this.buscarCdps, principal: this.buscarPrincipales, articulo: this.buscarArticulos })[this.strModal]?.(pagina);
        },

        mostrarPagina(objData, pagina) {
            this.isLoading = false;
            if (!objData.status) {
                this.arrModal = [];
                alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas;
            this.intTotalModal = objData.total;
        },

        abrirCdps() {
            if (this.intId) {
                return;
            }
            this.abrirModal("cdp");
            if (!this.objFiltroCdp.dateFrom) {
                this.objFiltroCdp.dateFrom = this.strHoy.slice(0, 4) + "-01-01";
                this.objFiltroCdp.dateTo = this.strHoy;
            }
            this.buscarCdps(1);
        },

        async buscarCdps(pagina = 1) {
            this.isLoading = true;
            const f = this.objFiltroCdp;
            this.mostrarPagina(await post("cdps", { date_from: f.dateFrom, date_to: f.dateTo, area: f.area, number: f.number, text: this.strBuscarModal, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        async elegirCdp(cdp) {
            this.strModal = "";
            const form = this.objForm;
            form.cdp = cdp.number;
            form.cdpFiscalYear = cdp.fiscalYear;
            form.purpose = cdp.purpose;
            form.value = String(cdp.value);
            this.strValor = enTexto(form.value);
            const objData = await post("solicitud", { cdp: cdp.number, fiscal_year: cdp.fiscalYear });
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            const s = objData.solicitud;
            form.documentType = s.documentType;
            form.contractType = s.contractType;
            form.actNumber = s.actNumber;
            form.actDate = s.actDate;
            form.procurementPlan = s.procurementPlan === "0" ? NO_APLICA : s.procurementPlan;
            form.procurementMethod = s.procurementMethod;
            form.months = s.months;
        },

        cambiarAdicion() {
            if (!this.objForm.isAddition) {
                this.objForm.principalId = 0;
                this.objForm.principalNumber = "";
            }
        },

        abrirPrincipales() {
            if (!this.objForm.cdp) {
                alerta("Por favor, selecciona primero el CDP antes de elegir el contrato principal.", "warning");
                return;
            }
            this.abrirModal("principal");
            this.buscarPrincipales(1);
        },

        async buscarPrincipales(pagina = 1) {
            this.isLoading = true;
            this.mostrarPagina(await post("principales", { fiscal_year: this.objForm.date.slice(0, 4), text: this.strBuscarModal, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        /** Copia los datos del contrato principal. */
        elegirPrincipal(registro) {
            if (this.intId && registro.id === this.intId) {
                alerta("No puede seleccionar el mismo registro como consecutivo principal.", "warning");
                return;
            }
            this.strModal = "";
            Object.assign(this.objForm, {
                principalId: registro.id,
                principalNumber: String(registro.number),
                governmentType: registro.governmentType,
                documentType: registro.documentType,
                contractType: registro.contractType,
                contractNumber: registro.contractNumber,
                thirdParty: registro.thirdParty,
                thirdPartyName: registro.thirdPartyName,
                bankAccount: registro.bankAccount,
                supervisor: registro.supervisor,
                supervisorName: registro.supervisorName,
                supervisorPost: "",
                secopCode: registro.secopCode,
                paymentTerms: registro.paymentTerms,
                secopType: registro.secopType,
            });
            if (registro.supervisor) {
                this.getTercero("supervisor");
            }
        },

        /** Recibe a quien se escogió como tercero, supervisor o cesion; null lo deja vacío. */
        elegirTercero(destino, tercero) {
            const campo = { tercero: "thirdParty", supervisor: "supervisor", cesion: "assignee" }[destino];
            this.objForm[campo] = tercero?.document ?? "";
            this.getTercero(destino);
        },

        /**
         * Trae el nombre del tercero escogido. Un contratista nuevo pierde la
         * cuenta anterior: toma la suya si tiene una sola y, si tiene varias, se
         * abre la ventana para escogerla.
         */
        async getTercero(destino) {
            const form = this.objForm;
            const [campo, nombre] = { tercero: ["thirdParty", "thirdPartyName"], supervisor: ["supervisor", "supervisorName"], cesion: ["assignee", "assigneeName"] }[destino];
            form[campo] = String(form[campo] ?? "").trim();
            form[nombre] = "";
            if (destino === "tercero") {
                form.bankAccount = "";
            }
            if (destino === "supervisor") {
                form.supervisorPost = "";
            }
            if (form[campo] === "") {
                return;
            }
            const objData = await post("tercero", { document: form[campo] });
            if (!objData.status) {
                await alerta(objData.msg, "warning");
                form[campo] = "";
                return;
            }
            form[nombre] = objData.nombre;
            if (destino === "supervisor") {
                form.supervisorPost = objData.cargo;
            }
            if (destino === "tercero") {
                if (objData.cuentas.length === 0) {
                    this.avisarSinCuentas();
                } else if (objData.cuentas.length === 1) {
                    form.bankAccount = objData.cuentas[0].number;
                } else {
                    this.abrirModal("banco");
                    this.arrModal = objData.cuentas;
                }
            }
        },

        /** Abre el contratista en Parametrización > Tesorería > Terceros, en otra pestaña. */
        async editarTercero() {
            const documento = String(this.objForm.thirdParty ?? "").trim();
            if (documento === "" || this.objForm.thirdPartyName === "") {
                alerta("No hay tercero seleccionado.", "info");
                return;
            }
            const pestana = window.open("", "_blank");
            const objData = await post("tercero", { document: documento });
            if (!objData.status || !objData.id) {
                pestana?.close();
                alerta(objData.msg || "El tercero no existe.", "warning");
                return;
            }
            const url = base_url + "/parametrizacion/tesoreria/terceros/editar/" + objData.id;
            if (pestana) {
                pestana.location.href = url;
            } else {
                window.open(url, "_blank");
            }
        },

        async abrirCuentas() {
            if (this.objForm.thirdParty === "" || this.objForm.thirdPartyName === "") {
                alerta("Por favor, selecciona un tercero para visualizar los bancos disponibles.", "warning");
                return;
            }
            this.isLoading = true;
            const objData = await post("tercero", { document: this.objForm.thirdParty });
            this.isLoading = false;
            const cuentas = objData.status ? objData.cuentas : [];
            if (!cuentas.length) {
                this.avisarSinCuentas();
                return;
            }
            this.abrirModal("banco");
            this.arrModal = cuentas;
        },

        /** Avisa que el contratista no tiene cuenta bancaria y ofrece editarlo en Terceros. */
        async avisarSinCuentas() {
            const respuesta = await Swal.fire({
                icon: "warning",
                title: "El tercero no tiene cuenta bancaria",
                text: "Debe editar el tercero para agregarle una cuenta bancaria y luego escogerla aquí.",
                showCancelButton: true,
                confirmButtonText: "Editar tercero",
                cancelButtonText: "Cerrar",
            });
            if (respuesta.isConfirmed) {
                this.editarTercero();
            }
        },

        elegirCuenta(cuenta) {
            this.objForm.bankAccount = cuenta.number;
            this.strModal = "";
        },

        abrirArticulos() {
            this.abrirModal("articulo");
            this.strUnspsc = "";
            this.buscarArticulos(1);
        },

        async buscarArticulos(pagina = 1) {
            this.isLoading = true;
            this.mostrarPagina(await post("articulos", { text: this.strBuscarModal, unspsc: this.strUnspsc, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        elegirArticulo(articulo) {
            Object.assign(this.objArticulo, { article_code: articulo.code, description: articulo.name, unit: articulo.unit });
            this.strModal = "";
        },

        crearArticulo() {
            window.open(base_url + "/almacen/recursos/articulo/crear", "_blank")?.focus();
        },
    },
};
