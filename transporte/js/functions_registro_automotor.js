const URL = "transporte/controllers/RegistroAutomotorController.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            txtSearch: '',
            id: 0,
            tabs: '1',

            /* Datos Basicos */
            dateTramite: '',
            placa: '',
            departamentoCod: '',
            municipioCod: '',
            propietarioDocument: '',
            propietarioName: '',

            /* Caracterizacion de vehiculo */
            claseName: '',
            claseId: '',
            marcaName: '',
            marcaId: '',
            lineaName: '',
            lineaId: '',
            combustibleName: '',
            combustibleId: '',
            color: '',
            modeloName: '',
            cilindrajeName: '',
            cilindrajeId: '',
            capacidad: 0,
            ocupantes: 0,
            potencia: 0,
            tipoPublicoName: '',
            tipoPublicoId: '',
            carroceriaId: '',
            carroceriaName: '',
            vehiculoAntiguo: 'N',
            blindaje: 'N',
            fechaBlindaje: '',
            desmontajeBlindaje: 'N',
            fechaDesmontaje: '',
            numeroMotor: '',
            numeroChasis: '',
            numeroSerie: '',
            numeroVin: '',
            servicioName: '',
            servicioId: '',

            /* Modal terceros */
            modalTerceros: false,
            arrTerceros: [], arrTercerosCopy: [],
            txtSearchTercero: '',

            /* Modal Caracterizacion */
            modalCaracterizacion: false,
            titleCaracterizacion: '',
            accionCaracterizacion: '',
            txtSearchCaracterizacion: '',
            arrCaracterizacion: [],

            /* Arrys caracterización */
            arrDepartamentos: [],
            arrMunicipios: [],
            arrClases: [],
            arrMarcas: [],
            arrLineas: [],
            arrCombustibles: [],
            arrCilindrajes: [],
            arrPublicos: [],
            arrCarrocerias: [],
            arrServicios: [],
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDaraSearch();
        }else if(this.intPageVal == 3){
            this.getDataEdit();
        }
    },
    methods: {
        async getDataCreate() {
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTercerosCopy = objData.terceros;
            this.arrDepartamentos = objData.departamentos;
            this.arrMunicipios = objData.municipios;
            this.arrClases = objData.clases;
            this.arrMarcas = objData.marcas;
            this.arrCombustibles = objData.combustibles;
            this.arrCilindrajes = objData.cilindrajes;
            this.arrPublicos = objData.tipo_publicos;
            this.arrCarrocerias = objData.carrocerias;
            this.arrServicios = objData.servicios;
            this.isLoading = false;
        },

        async getDataLineas(marcaId) {
            let formData = new FormData();
            formData.append("action", "getLineas");
            formData.append("marcaId", marcaId);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLineas = objData.lineas;
        },

        async desplegarModal(option) {
            if (option == "Clases") {
                this.arrCaracterizacion = this.arrClases;
            } else if (option == "Lineas") {
                if (this.marcaId == "") { 
                    Swal.fire("Atención!","Debe seleccionar primero la Marca","warning");
                    return false;
                }
                await this.getDataLineas(this.marcaId);
                this.arrCaracterizacion = this.arrLineas;
            } else if (option == "Combustibles") {
                this.arrCaracterizacion = this.arrCombustibles;
            } else if (option == "Tipo Publicos") {
                this.arrCaracterizacion = this.arrPublicos;
            } else if (option == "Carrocerias") {
                this.arrCaracterizacion = this.arrCarrocerias;
            } else if (option == "Tipo Servicios") {
                this.arrCaracterizacion = this.arrServicios;
            }

            this.titleCaracterizacion = option;
            this.accionCaracterizacion = option;
            this.modalCaracterizacion = true;
        },

        filterArray(option) {
            let search = "";
            let data = [];

            switch (option) {
                case "modalTercero":
                    if (this.txtSearchTercero != "") {
                        search = this.txtSearchTercero.toLowerCase();
                        this.arrTerceros = [...this.arrTercerosCopy.filter(e=>e.cedulanit.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    } else {
                        this.arrTerceros = [];
                    }
                    
                    break;
            
                case "inputTercero":
                    search = this.documentPropietario.toLowerCase();
                    data = JSON.parse(JSON.stringify(this.arrTercerosCopy.filter(e=>e.cedulanit==search)));
                    if (data.length > 0) {
                        this.fillForm('tercero', data[0]);
                    } else {
                        Swal.fire("Atención!","El documento del propietario no fue encontrado","warning");
                        this.documentPropietario = this.namePropietario = "";
                    }               
                    break;
                
                case "Clases":
                    search = this.txtSearchCaracterizacion  .toLowerCase();
                    this.arrCaracterizacion = [...this.arrClases.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;
                
                case "Marcas":
                    if (this.txtSearchCaracterizacion != "") {
                        search = this.txtSearchCaracterizacion.toLowerCase();
                        this.arrCaracterizacion = [...this.arrMarcas.filter(e=>e.nombre.toLowerCase().includes(search))];
                    } else {
                        this.txtSearchCaracterizacion = [];
                    }
                    break;

                case "Lineas":
                    search = this.txtSearchCaracterizacion.toLowerCase();
                    this.arrCaracterizacion = [...this.arrLineas.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;

                case "Combustibles":
                    search = this.txtSearchCaracterizacion.toLowerCase();
                    this.arrCaracterizacion = [...this.arrCombustibles.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;

                case "Cilindrajes":
                    if (this.txtSearchCaracterizacion != "")  {
                        search = this.txtSearchCaracterizacion.toLowerCase();
                        this.arrCaracterizacion = [...this.arrCilindrajes.filter(e=>e.nombre.toLowerCase().includes(search))];
                    } else {
                        this.arrCaracterizacion = [];
                    }
                    break;
                
                case "Tipo Publicos":
                    search = this.txtSearchCaracterizacion.toLowerCase();
                    this.arrCaracterizacion = [...this.arrPublicos.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;

                case "Carrocerias":
                    search = this.txtSearchCaracterizacion.toLowerCase();
                    this.arrCaracterizacion = [...this.arrCarrocerias.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;

                case "Tipo Servicios":
                    search = this.txtSearchCaracterizacion.toLowerCase();
                    this.arrCaracterizacion = [...this.arrServicios.filter(e=>e.nombre.toLowerCase().includes(search))];
                    break;
                
                default:
                    console.log("Error, opción no encontrada");
                    break;
            }
        },

        fillForm(option, item) {
            switch (option) {
                case "tercero":
                    this.propietarioDocument = item.cedulanit;
                    this.propietarioName = item.nombre;
                    this.txtSearchTercero = "";
                    this.modalTerceros = false;
                    this.arrTerceros = [];
                    break;

                case "Clases":
                    this.claseId = item.id;
                    this.claseName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Marcas":
                    this.marcaId = item.id;
                    this.marcaName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Lineas":
                    this.lineaId = item.id;
                    this.lineaName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;
                
                case "Combustibles":
                    this.combustibleId = item.id;
                    this.combustibleName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Cilindrajes":
                    this.cilindrajeId = item.id;
                    this.cilindrajeName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Tipo Publicos":
                    this.tipoPublicoId = item.id;
                    this.tipoPublicoName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Carrocerias":
                    this.carroceriaId = item.id;
                    this.carroceriaName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;

                case "Tipo Servicios":
                    this.servicioId = item.id;
                    this.servicioName = item.nombre;
                    this.txtSearchCaracterizacion = "";
                    this.modalCaracterizacion = false;
                    this.arrCaracterizacion = [];
                    break;
                default:
                    break;
            }
        }
    },
    computed:{

    }
})
