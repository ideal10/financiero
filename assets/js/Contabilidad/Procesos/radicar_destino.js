import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const app = ({
    components: {
        "app-button": Button,
        "multiselect": Multiselect,
    },
    data() {
        return {
            isLoading: false,
            arrBotones: [],
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            errores: [],
            arrConsecutivos: [],
            consecutivo: '',

            arrVigencias: [],
            arrDestinosCompra: [],
            arrRetenciones: [],
            selectDestinoCompraGlobal: '',
            rpCargado: '',
            isConsultingRp: false,
            ultimoRpConsultado: '',
            informacionRp: {
                id: '',
                estado: '',
                vigencia: '',
                rp: '',
                fecha: '',
                numeroContrato: '',
                numeroCdp: '',
                documentoTercero: '',
                nombreTercero: '',
                objeto: '',
                valor: '',
                valorSinFormato: 0,
                idRegistroContrato: '',
                secopUrl: '',
            },
            arrDetalleRp: [],

            /* Retenciones */
            noAplicaRetenciones: false,
            retencionSeleccionada: null,
            retencionForm: {
                porcentaje: '',
                porcentajeFormat: '',
                valor: 0,
                valorFormat: ''
            },
            arrRetencionesAgregadas: [],

            /* Modal RP */
            modalRps: false,
            txtSearchRp: '',
            arrRps: [],

            /* Modal Cuenta Débito */
            modalCuentaDebito: false,
            arrCuentasDebito: [],
            indexFilaDetalle: null,
            indexInputCuenta: null,

            /* Buscar */
            arrDataBuscar: [],
            filtroCodigo: '',
            filtroRp: '',
            filtroObjeto: '',
            filtroTercero: '',
            filtroFechaInicial: '',
            filtroFechaFinal: '',
            filtroEstado: '',
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType?.value;
        if (intPageVal == 3) {
            //Funcion buscar
            const date = new Date();
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            this.filtroFechaInicial = `${year}-01-01`;
            this.filtroFechaFinal = `${year}-${month}-${day}`;
            this.getDataBuscar();
        } else if (intPageVal == 2) {
            //Funcion visualizar / editar
            this.consecutivo = this.$refs.consecutivo?.value || '';
            if (this.consecutivo) {
                this.getDataView(this.consecutivo);
            }
        } else {
            //Funcion crear
            const date = new Date();
            this.arrVigencias[0] = date.getFullYear()-1;
            this.arrVigencias[1] = date.getFullYear();
            this.informacionRp.vigencia = date.getFullYear();
            this.getDataCreate();
        }
    },
    computed: {
        totalRetenciones() {
            return this.arrRetencionesAgregadas.reduce((acc, item) => acc + (parseFloat(item.valor) || 0), 0);
        }
    },
    methods: {
        async getDataCreate() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataCreate");
                const objData = await response.data;
                this.arrDestinosCompra = objData.destinos_compra || [];
                this.arrRetenciones = objData.retenciones || [];
            } catch (error) {
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataView(id) {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataView", {
                    id: id
                });
                const objData = await response.data;
                if (objData.status && objData.cabecera) {
                    const cab = objData.cabecera;
                    this.informacionRp.id = cab.id;
                    this.informacionRp.vigencia = cab.vigencia;
                    this.informacionRp.rp = cab.rp;
                    this.informacionRp.fecha = cab.fecha;
                    this.informacionRp.numeroContrato = cab.contrato;
                    this.informacionRp.numeroCdp = cab.idcdp;
                    this.informacionRp.documentoTercero = cab.tercero;
                    this.informacionRp.nombreTercero = cab.nombre_tercero;
                    this.informacionRp.objeto = cab.objeto;
                    this.informacionRp.valorSinFormato = parseFloat(cab.valor) || 0;
                    this.informacionRp.valor = viewFormatNumber(cab.valor);
                    this.informacionRp.idRegistroContrato = cab.id_registro_contrato || '';
                    this.informacionRp.secopUrl = cab.secop_url || '';
                    this.informacionRp.estado = cab.estado || 'S';
                    this.rpCargado = cab.rp || '';

                    this.arrDestinosCompra = objData.destinos_compra || [];
                    this.arrRetenciones = objData.retenciones || [];

                    this.arrDetalleRp = (objData.detalle || []).map(item => ({
                        ...item,
                        destino_compra: item.destino_compra || '',
                        contabiliza: item.contabiliza || 'S',
                        cuentas_contables: (item.cuentas_contables && item.cuentas_contables.length > 0)
                            ? item.cuentas_contables
                            : [{ cuenta_debito: item.cuenta_debito || '', cuenta_credito: item.cuenta_credito || '' }]
                    }));

                    const retRadicadas = objData.retenciones_radicadas || [];
                    if (retRadicadas.length > 0) {
                        this.noAplicaRetenciones = false;
                        this.arrRetencionesAgregadas = retRadicadas.map(ret => ({
                            id: ret.id_retencion || ret.idretencion || ret.id,
                            idretencion: ret.id_retencion || ret.idretencion || ret.id,
                            codigo: ret.codigo || '',
                            nombre: ret.nombre || '',
                            porcentaje: parseFloat(ret.porcentaje) || 0,
                            valor: parseFloat(ret.valor) || 0
                        }));
                    } else {
                        this.noAplicaRetenciones = true;
                        this.arrRetencionesAgregadas = [];
                    }
                    
                    this.arrConsecutivos = objData.consecutivos;
                } else {
                    Swal.fire("Atención", objData.msg || "No se encontró la información del radicado", "warning");
                }
            } catch (error) {
                console.error("Error cargando información del radicado:", error);
                Swal.fire("info", "Error al cargar la información del radicado", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataRps(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataRps", {
                    vigencia: this.informacionRp.vigencia,
                    txt_search: this.txtSearchRp,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.arrRps = objData.rps || [];
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.modalRps = true;
            } catch (error) {
                console.error("Error cargando datos de registros presupuestales:", error);
                Swal.fire("info", "Error al cargar los registros presupuestales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        aplicarDatosRp(objData) {
            this.informacionRp.rp = objData.rp.consvigencia;
            this.informacionRp.fecha = objData.rp.fecha;
            this.informacionRp.numeroContrato = objData.rp.contrato;
            this.informacionRp.numeroCdp = objData.rp.idcdp;
            this.informacionRp.documentoTercero = objData.rp.tercero;
            this.informacionRp.nombreTercero = objData.rp.nombre_tercero;
            this.informacionRp.objeto = objData.rp.objeto;
            this.informacionRp.valorSinFormato = parseFloat(objData.rp.valor) || 0;
            this.informacionRp.valor = viewFormatNumber(objData.rp.valor);
            this.informacionRp.idRegistroContrato = objData.rp.id_registro_contrato || '';
            this.informacionRp.secopUrl = objData.rp.secop_url || '';
            this.selectDestinoCompraGlobal = '';
            this.arrDetalleRp = (objData.detalle || []).map(item => ({
                ...item,
                destino_compra: '',
                contabiliza: 'S',
                cuentas_contables: [
                    { cuenta_debito: '', cuenta_credito: '' }
                ]
            }));
            this.seleccionarRetencion();
            this.arrRetencionesAgregadas.forEach(ret => {
                ret.valor = Math.round(this.informacionRp.valorSinFormato * ((parseFloat(ret.porcentaje) || 0) / 100));
            });
            this.rpCargado = objData.rp.consvigencia;
            this.ultimoRpConsultado = String(objData.rp.consvigencia);
        },

        async selectRp(rp) {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataRp", {
                    rp: rp,
                    vigencia: this.informacionRp.vigencia
                });
                const objData = await response.data;
                if (objData.status && objData.rp) {
                    this.aplicarDatosRp(objData);
                    this.modalRps = false;
                } else {
                    Swal.fire("Atención", objData.msg || "No se encontró la información del RP seleccionado", "warning");
                }
            } catch (error) {
                console.error("Error cargando información del RP:", error);
                Swal.fire("info", "Error al cargar la información del RP", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async consultarRpManual() {
            const rpIngresado = (this.informacionRp.rp || '').toString().trim();
            if (!rpIngresado) {
                this.limpiarInformacionRp(true);
                return;
            }

            if (this.isConsultingRp) {
                return;
            }

            if (this.ultimoRpConsultado && String(this.ultimoRpConsultado) === String(rpIngresado)) {
                return;
            }

            if (!this.informacionRp.vigencia) {
                Swal.fire("Atención", "Debe seleccionar una vigencia antes de consultar el RP", "warning");
                this.informacionRp.rp = '';
                return;
            }

            this.isConsultingRp = true;
            this.ultimoRpConsultado = rpIngresado;

            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataRp", {
                    rp: rpIngresado,
                    vigencia: this.informacionRp.vigencia
                });
                const objData = await response.data;
                if (objData.status && objData.rp) {
                    this.aplicarDatosRp(objData);
                } else {
                    const msg = objData.msg || "No se encontró la información del RP ingresado";
                    Swal.fire("Atención", msg, "warning");
                    this.limpiarInformacionRp(false);
                }
            } catch (error) {
                console.error("Error consultando RP manual:", error);
                Swal.fire("info", "Error al consultar la información del RP", "info");
                this.limpiarInformacionRp(false);
            } finally {
                this.isLoading = false;
                this.isConsultingRp = false;
            }
        },

        limpiarInformacionRp(limpiarUltimo = true) {
            this.informacionRp.rp = '';
            this.informacionRp.fecha = '';
            this.informacionRp.numeroContrato = '';
            this.informacionRp.numeroCdp = '';
            this.informacionRp.documentoTercero = '';
            this.informacionRp.nombreTercero = '';
            this.informacionRp.objeto = '';
            this.informacionRp.valor = '';
            this.informacionRp.valorSinFormato = 0;
            this.informacionRp.idRegistroContrato = '';
            this.informacionRp.secopUrl = '';

            this.selectDestinoCompraGlobal = '';
            this.arrDetalleRp = [];

            this.noAplicaRetenciones = false;
            this.retencionSeleccionada = null;
            this.retencionForm = {
                porcentaje: '',
                porcentajeFormat: '',
                valor: 0,
                valorFormat: ''
            };
            this.arrRetencionesAgregadas = [];

            this.txtSearchRp = '';
            this.arrRps = [];
            this.arrCuentasDebito = [];
            this.indexFilaDetalle = null;
            this.indexInputCuenta = null;
            this.rpCargado = '';
            if (limpiarUltimo) {
                this.ultimoRpConsultado = '';
            }
        },

        cambiarDestinoCompra(item) {
            this.limpiarCuentasFila(item);
        },

        limpiarCuentasFila(item) {
            if (!item) return;
            const tieneCuentas = (item.cuentas_contables || []).some(cta => 
                (cta.cuenta_debito && String(cta.cuenta_debito).trim() !== '') || 
                (cta.cuenta_credito && String(cta.cuenta_credito).trim() !== '')
            ) || (item.cuenta_debito && String(item.cuenta_debito).trim() !== '') || (item.cuenta_credito && String(item.cuenta_credito).trim() !== '');

            if (tieneCuentas) {
                item.cuentas_contables = [
                    { cuenta_debito: '', cuenta_credito: '' }
                ];
                item.cuenta_debito = '';
                item.cuenta_credito = '';
            }
        },

        aplicarDestinoCompraGlobal() {
            this.arrDetalleRp.forEach(item => {
                if (item.destino_compra !== this.selectDestinoCompraGlobal) {
                    item.destino_compra = this.selectDestinoCompraGlobal;
                    this.limpiarCuentasFila(item);
                }
            });
        },

        cambiarVigencia() {
            if (this.informacionRp.rp !== '' || this.arrDetalleRp.length > 0) {
                this.limpiarInformacionRp();
            }
        },

        viewContrato(tipo) {
            if (tipo === 1) {
                if (!this.informacionRp.idRegistroContrato) {
                    Swal.fire("Atención", "No se encontró el código del registro de contrato", "warning");
                    return;
                }
                window.open(base_url + "/ccp-registroContratoEditar?id=" + this.informacionRp.idRegistroContrato, "_blank");
            } else if (tipo === 2) {
                if (!this.informacionRp.secopUrl || this.informacionRp.secopUrl.trim() === "") {
                    Swal.fire("Atención", "No está parametrizada la URL del SECOP en el registro del contrato", "warning");
                    return;
                }
                window.open(this.informacionRp.secopUrl.trim(), "_blank");
            }
        },

        async getDataCuentasDebito(index, idxCta = 0) {
            if (this.informacionRp.estado === 'N') {
                return;
            }
            const fila = this.arrDetalleRp[index];
            if (!fila.destino_compra) {
                Swal.fire("Atención", "Debe seleccionar el destino de compra en esta fila antes de buscar la cuenta débito", "warning");
                return;
            }

            try {
                this.indexFilaDetalle = index;
                this.indexInputCuenta = idxCta;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataCuentasDebito", {
                    cuenta: fila.cuenta,
                    sector: fila.codigo_sector,
                    destino: fila.destino_compra,
                    seccion: fila.seccion_presupuestal
                });
                const objData = await response.data;
                this.arrCuentasDebito = objData.cuentas_debito || [];
                this.modalCuentaDebito = true;
            } catch (error) {
                console.error("Error cargando cuentas contables débito:", error);
                Swal.fire("info", "Error al cargar las cuentas contables débito", "info");
            } finally {
                this.isLoading = false;
            }
        },

        selectCuentaDebito(data) {
            if (
                this.indexFilaDetalle !== null &&
                this.indexInputCuenta !== null &&
                this.arrDetalleRp[this.indexFilaDetalle]?.cuentas_contables[this.indexInputCuenta]
            ) {
                this.arrDetalleRp[this.indexFilaDetalle].cuentas_contables[this.indexInputCuenta].cuenta_debito = data.cuenta;
                this.arrDetalleRp[this.indexFilaDetalle].cuentas_contables[this.indexInputCuenta].cuenta_credito = data.asociado_a || '';
            }
            this.modalCuentaDebito = false;
        },

        agregarInputCuenta(index) {
            const fila = this.arrDetalleRp[index];
            if (fila && fila.cuentas_contables.length < 3) {
                fila.cuentas_contables.push({ cuenta_debito: '', cuenta_credito: '' });
            }
        },

        quitarInputCuenta(index) {
            const fila = this.arrDetalleRp[index];
            if (fila && fila.cuentas_contables.length > 1) {
                fila.cuentas_contables.pop();
            }
        },

        cambiarNoAplicaRetenciones() {
            if (this.noAplicaRetenciones) {
                if (!this.informacionRp.rp) {
                    this.noAplicaRetenciones = false;
                    Swal.fire("Atención", "Debe seleccionar primero un registro presupuestal", "warning");
                    return;
                }
                this.retencionSeleccionada = null;
                this.seleccionarRetencion();
                this.arrRetencionesAgregadas = [];
            }
        },

        seleccionarRetencion() {
            if (!this.retencionSeleccionada) {
                this.retencionForm.porcentaje = '';
                this.retencionForm.porcentajeFormat = '';
                this.retencionForm.valor = 0;
                this.retencionForm.valorFormat = '';
                return;
            }

            if (!this.informacionRp.rp) {
                this.retencionSeleccionada = null;
                this.retencionForm.porcentaje = '';
                this.retencionForm.porcentajeFormat = '';
                this.retencionForm.valor = 0;
                this.retencionForm.valorFormat = '';
                Swal.fire("Atención", "Debe seleccionar primero un registro presupuestal antes de elegir una retención", "warning");
                return;
            }

            const porcentaje = parseFloat(this.retencionSeleccionada.retencion) || 0;
            const valorRp = parseFloat(this.informacionRp.valorSinFormato) || 0;
            const valorCalculado = Math.round(valorRp * (porcentaje / 100));

            this.retencionForm.porcentaje = porcentaje;
            this.retencionForm.porcentajeFormat = porcentaje + '%';
            this.retencionForm.valor = valorCalculado;
            this.retencionForm.valorFormat = viewFormatNumber(valorCalculado);
        },

        agregarRetencion() {
            if (!this.informacionRp.rp) {
                Swal.fire("Atención", "Debe seleccionar primero un registro presupuestal", "warning");
                return;
            }

            if (!this.retencionSeleccionada) {
                Swal.fire("Atención", "Debe seleccionar una retención", "warning");
                return;
            }

            const existe = this.arrRetencionesAgregadas.some(r => r.codigo === this.retencionSeleccionada.codigo || r.id === this.retencionSeleccionada.id);
            if (existe) {
                Swal.fire("Atención", "Esta retención ya fue agregada", "warning");
                return;
            }

            const nuevoTotal = this.totalRetenciones + (parseFloat(this.retencionForm.valor) || 0);
            const valorRp = parseFloat(this.informacionRp.valorSinFormato) || 0;
            if (nuevoTotal > valorRp) {
                Swal.fire("Atención", "El total de las retenciones no puede ser mayor al valor del RP", "warning");
                return;
            }

            this.arrRetencionesAgregadas.push({
                id: this.retencionSeleccionada.id,
                idretencion: this.retencionSeleccionada.id,
                codigo: this.retencionSeleccionada.codigo,
                nombre: this.retencionSeleccionada.nombre,
                porcentaje: this.retencionForm.porcentaje,
                valor: this.retencionForm.valor
            });

            this.retencionSeleccionada = null;
            this.seleccionarRetencion();
        },

        eliminarRetencion(index) {
            this.arrRetencionesAgregadas.splice(index, 1);
        },

        editarRetencion(item) {
            const idTeso = item ? (item.idretencion || item.id) : null;
            if (idTeso) {
                window.open(base_url + "/teso-retencionesPagoEditar.php?id=" + idTeso, "_blank");
            }
        },

        validarFormulario() {
            if (!this.informacionRp.vigencia) {
                Swal.fire("Atención", "Debe seleccionar la vigencia", "warning");
                return false;
            }

            if (!this.informacionRp.rp || this.arrDetalleRp.length === 0) {
                Swal.fire("Atención", "Debe seleccionar un registro presupuestal", "warning");
                return false;
            }

            const faltaDestino = this.arrDetalleRp.some(item => !item.destino_compra || item.destino_compra === '');
            if (faltaDestino) {
                this.showTab(1);
                Swal.fire("Atención", "Debe seleccionar el destino de compra en todas las filas del detalle", "warning");
                return false;
            }

            const faltaCuentas = this.arrDetalleRp.some(
                item =>
                    !item.cuentas_contables ||
                    item.cuentas_contables.length === 0 ||
                    item.cuentas_contables.some(cta => !cta.cuenta_debito || !cta.cuenta_credito)
            );
            if (faltaCuentas) {
                this.showTab(2);
                Swal.fire("Atención", "Debe seleccionar la cuenta débito y crédito en todas las filas de la programación contable", "warning");
                return false;
            }

            if (!this.noAplicaRetenciones && this.arrRetencionesAgregadas.length === 0) {
                this.showTab(3);
                Swal.fire("Atención", "Debe agregar al menos una retención o marcar la opción de que no aplican retenciones", "warning");
                return false;
            }

            return true;
        },

        async save() {
            if (!this.validarFormulario()) {
                return;
            }

            try {
                const result = await mostrarConfirmacion("guardar", "guardar");
                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/save", {
                        informacion_rp: this.informacionRp,
                        detalle_rp: this.arrDetalleRp,
                        retenciones: this.arrRetencionesAgregadas,
                        no_aplica_retenciones: this.noAplicaRetenciones
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (objData.id) {
                            this.redireccionVer(objData.id);
                        }
                    } else {
                        Swal.fire("Atención", objData.msg, "warning");
                    }
                }
            } catch (error) {
                console.error("Error guardando radicación de destino de compra:", error);
                Swal.fire("info", "Error al guardar la radicación de destino de compra", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async update() {
            if (this.informacionRp.estado === 'N') {
                Swal.fire("Atención", "Este radicado se encuentra anulado y no puede ser modificado", "warning");
                return;
            }

            if (!this.validarFormulario()) {
                return;
            }

            try {
                const result = await mostrarConfirmacion("actualizar", "actualizar");
                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/update", {
                        id: this.informacionRp.id || this.consecutivo,
                        informacion_rp: this.informacionRp,
                        detalle_rp: this.arrDetalleRp,
                        retenciones: this.arrRetencionesAgregadas,
                        no_aplica_retenciones: this.noAplicaRetenciones
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Actualizado", objData.msg, "success");
                        this.getDataView(this.informacionRp.id || this.consecutivo);
                    } else {
                        Swal.fire("Atención", objData.msg, "warning");
                    }
                }
            } catch (error) {
                console.error("Error actualizando radicación de destino de compra:", error);
                Swal.fire("info", "Error al actualizar la radicación de destino de compra", "info");
            } finally {
                this.isLoading = false;
            }
        },

        /* MÉTODOS GENERALES*/

        formatInputNumber(conFormato, sinFormato) {
            // Obtener valor usando ruta de propiedad
            const getValue = (obj, path) => {
                return path.split('.').reduce((current, prop) => current[prop], obj);
            };
            
            // Establecer valor usando ruta de propiedad
            const setValue = (obj, path, value) => {
                const parts = path.split('.');
                let current = obj;
                for (let i = 0; i < parts.length - 1; i++) {
                    current = current[parts[i]];
                }
                current[parts[parts.length - 1]] = value;
            };

            // Partir del valor sin formato para evitar acumular símbolos
            let valor = getValue(this, conFormato);
            valor = valor.replace(/[^0-9.]/g, "");
            
            const formateado = formatNumber(valor);
            setValue(this, conFormato, formateado);
            setValue(this, sinFormato, valor);
        },

        async getDataBuscar(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/getDataSearch", {
                    codigo: this.filtroCodigo,
                    rp: this.filtroRp,
                    objeto: this.filtroObjeto,
                    tercero: this.filtroTercero,
                    fecha_inicial: this.filtroFechaInicial,
                    fecha_final: this.filtroFechaFinal,
                    estado: this.filtroEstado,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.arrDataBuscar = objData.data || [];
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                console.error("Error al buscar radicados:", error);
                Swal.fire("Error", "Error al buscar los radicados", "error");
            } finally {
                this.isLoading = false;
            }
        },

        editarRadicado(id) {
            if (!id) return;
            window.location.href = base_url + "/contabilidad/procesos/radicar-destino/ver/" + id;
        },

        async anularRadicado(item) {
            const idRadicado = (typeof item === 'object' && item !== null) 
                ? item.id 
                : (item || this.informacionRp.id || this.consecutivo);

            if (!idRadicado) return;

            if (this.informacionRp && this.informacionRp.estado === 'N') {
                Swal.fire("Atención", "Este radicado ya se encuentra anulado", "warning");
                return;
            }

            const rp = (item && item.rp) ? item.rp : (this.informacionRp?.rp || '');
            const textoRp = rp ? ` (RP ${rp})` : '';

            const result = await Swal.fire({
                title: "¿Está seguro?",
                text: `¿Desea anular el radicado con código ${idRadicado}${textoRp}?`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar"
            });

            if (result.isConfirmed) {
                try {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Contabilidad/Procesos/RadicarDestino/anular", {
                        id: idRadicado
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        Swal.fire("Éxito", objData.msg, "success");
                        if (typeof this.getDataView === 'function' && (this.informacionRp.id || this.consecutivo)) {
                            this.getDataView(idRadicado);
                        } else if (typeof this.getDataBuscar === 'function') {
                            this.getDataBuscar(this.paginaActual);
                        }
                    } else {
                        Swal.fire("Atención", objData.msg, "warning");
                    }
                } catch (error) {
                    console.error("Error al anular el radicado:", error);
                    Swal.fire("Error", "Ocurrió un error al procesar la anulación.", "error");
                } finally {
                    this.isLoading = false;
                }
            }
        },

        redireccionVer(id) {
            window.location.href = base_url + '/contabilidad/procesos/radicar-destino/ver/' + id;
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.informacionRp.id;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },

        showTab: function (tab) {
            if (!this.$refs.rTabs) return;
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent?.children;
            if (!tabsContent) return;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab - 1].classList.add("active");
            tabsContent[tab - 1].classList.add("active")
        },

        exportData(type) {
            if (type === "excel") {
                const form = document.createElement("form");
                form.method = "post";
                form.target = "_blank";
                form.action = base_url + "/Contabilidad/Procesos/RadicarDestino/excelBuscar";

                const addField = (name, value) => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                };

                const filtros = {
                    codigo: this.filtroCodigo,
                    rp: this.filtroRp,
                    objeto: this.filtroObjeto,
                    tercero: this.filtroTercero,
                    fecha_inicial: this.filtroFechaInicial,
                    fecha_final: this.filtroFechaFinal,
                    estado: this.filtroEstado
                };

                addField("filtros", JSON.stringify(filtros));

                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            }
        },
    },
});

const safeFormatFecha = (typeof formatFecha === "function") ? formatFecha : function (f) {
    if (!f) return "";
    const p = f.split("-");
    return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : f;
};

const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = safeFormatFecha;
App.mount("#myapp");
