const URL = "planeacion/solicitudCdp/controllers/cdp_controller.php";
const URLEXCEL = "";
const URLPDF = "";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            txtSearch: '',
            id: 0,
            /* fechas */
            fechaSolicitud: '',
            fechaVencimiento: '',
            diasASumar: 60,
            /* area */
            areas: [],
            codArea: '',
            /* datos paa */
            modalPaa: false,
            paa: [], paaCopy: [],
            idPaa: '',
            codPaa: '',
            nomPaa: '',
            modalidad: '',
            objeto: '',
            /* tipo presupuesto */
            tipoPresupuesto: '',
            tipoGastos: [],
            tipoGasto: '',
            modalSectores: false,
            sectores: [], sectoresCopy: [],
            codSector: '',
            nomSector: '',
            /* contrato o acto */
            tipoDocumento: '',
            tipoContrato: '',
            numeroActo: '',
            fechaActo: '',
            /* agregar detalle */
            tipoPresuDet: '',
            secciones: [],
            codSeccion: '',
            medioPago: 'CSF',
            vigenciasGastos: [],
            vigGasto: '1',
            modalCuentasCcpet: false,
            cuentasccpet: [], cuentasccpetCopy: [],
            cuenta: '',
            modalFuentes: false,
            fuentes: [], fuentesCopy: [],
            codFuente: '',
            /* Funcionamiento */
            modalCpc: false,
            arrayCpc: [], arrayCpcCopy: [],
            cpc: '',
            /* inversion */
            modalPrograma: false,
            programas: [], programasCopy: [],
            codPrograma: '',
            codSubPrograma: '',
            modalProducto: false,
            productos: [], productosCopy: [],
            codProducto: '',
            modalIndicador: false,
            indicadores: [], indicadoresCopy: [],
            codIndicador: '',
            modalBpin: false,
            arrayBpin: [], arrayBpinCopy: [],
            codBpin: '',
            modalDetalleSectorial: false,
            arraySectorial: [], arraySectorialCopy: [],
            codSectorial: '',
            modalPoliticaPublica: false,
            politicasPublicas: [], politicasPublicasCopy: [],
            codPoliticaPublica: '',
            /* valores */
            saldo: '',
            valor: '',
            valorFormat: '',
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.get();
        } else if (this.intPageVal == 2) {
            this.getEdit();
        } 
    },
    methods: {
        /* metodos para traer información */
        async get() {
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.paa = this.paaCopy = objData.paa;
            this.areas = objData.areas;
            this.tipoGastos = objData.tipoGastos;
            this.sectores = this.sectoresCopy = objData.sectores;
            this.secciones = objData.secciones;
            this.vigenciasGastos = objData.vigGasto;
            this.fuentes = this.fuentesCopy = objData.fuentes;
            this.arraySectorial = this.arraySectorialCopy = objData.detalleSectorial;
            this.politicasPublicas = this.politicasPublicasCopy = objData.politicasPublicas;
            this.isLoading = false;
        },

        /* metodos para procesar información */
        sumaDias() {
            const fecha = new Date(this.fechaSolicitud);
            fecha.setDate(fecha.getDate() + this.diasASumar);
            this.fechaVencimiento = fecha.toISOString().split("T")[0];
        },

        clearSector() {
            this.codPrograma = this.codSubPrograma = this.codProducto = this.codIndicador = this.codBpin = "";
        },

        clearTipoPresupuesto() {
            this.tipoGasto = this.codSector = this.nomSector = "";
        },

        clearTipoDocumento() {
            this.tipoContrato = this.numeroActo = this.fechaActo = "";
        },

        clearCuentas() {
            this.cuentasccpet = this.cuentasccpetCopy = [];
            this.cuenta = this.cpc = "";
        },

        async deployModal(option) {
            let search = "";
            const formData = new FormData();

            switch (option) {
                case "cuentaccpet":
                    if (this.tipoPresupuesto == "" || (this.tipoPresupuesto == 3 && this.tipoPresuDet == "")) {
                        Swal.fire("Atención!","Debe seleccionar primero el tipo de presupuesto","warning");
                        return false;
                    }

                    if (this.tipoPresupuesto == 1 && this.tipoGasto == "") {
                        Swal.fire("Atención!","Debe seleccionar primero el tipo de gasto","warning");
                        return false;
                    }
                    this.isLoading = true;
                    formData.append("action","cuentasccpet");
                    if (this.tipoPresupuesto == 1) {
                        formData.append("tipoPresupuesto",this.tipoPresupuesto);
                        formData.append("tipoGasto",this.tipoGasto);
                    } else if (this.tipoPresupuesto == 2){
                        formData.append("tipoPresupuesto",this.tipoPresupuesto);
                    } else {
                        formData.append("tipoPresupuesto",this.tipoPresuDet);
                    }

                    break;
 
                case "cpc":
                    if (this.cuenta == "") {
                        Swal.fire("Atención!","Debe seleccionar primero una cuenta ccpet","warning");
                        return false;
                    }
                    this.isLoading = true;
                    formData.append("action","cpc");
                    formData.append("cuenta",this.cuenta);
                    break; 
                
                case "programa":
                    if (this.codSector == "") {
                        Swal.fire("Atención!","Debe seleccionar primero un sector","warning");
                        return false;
                    }
                    formData.append("action","programa");
                    formData.append("codSector",this.codSector);
                    break;

                case "producto":
                    if (this.codPrograma == "") {
                        Swal.fire("Atención!","Debe seleccionar primero un programa","warning");
                        return false;
                    }
                    formData.append("action","producto");
                    formData.append("codPrograma",this.codPrograma);
                    break;

                case "indicador":
                    if (this.codProducto == "") {
                        Swal.fire("Atención!","Debe seleccionar primero un producto","warning");
                        return false;
                    }
                    formData.append("action","indicador");
                    formData.append("codProducto",this.codProducto);
                    break;

                case "bpin":
                    if (this.codIndicador == "" || this.codSeccion == "") {
                        Swal.fire("Atención!","Debe seleccionar primero un indicador y una dependencia","warning");
                        return false;
                    }
                    formData.append("action","bpin");
                    formData.append("codIndicador",this.codIndicador);
                    formData.append("codSeccion",this.codSeccion);
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }

            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (option == "cuentaccpet") {
                this.cuentasccpet = this.cuentasccpetCopy = objData.cuentas;
                this.modalCuentasCcpet = true;
            } else if (option == "cpc") {
                this.arrayCpc = this.arrayCpcCopy = objData.cpc;
                this.modalCpc = true;
            } else if (option == "programa") {
                this.programas = this.programasCopy = objData.programas;
                this.modalPrograma = true;
            } else if (option == "producto") {
                this.productos = this.productosCopy = objData.productos;
                this.modalProducto = true;
            } else if (option == "indicador") {
                this.indicadores = this.indicadoresCopy = objData.indicadores;
                this.modalIndicador = true;
            } else if (option == "bpin") {
                this.arrayBpin = this.arrayBpinCopy = objData.bpin;
                this.modalBpin = true;
            }
        },

        async searchData(option) {
            let search = "";

            switch (option) {
                case "paa":
                    search = this.txtSearch.toLowerCase();
                    this.paa = [...this.paaCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.descripcion.toLowerCase().includes(search))];
                    break;
                
                case "modalSector":
                    search = this.txtSearch.toLowerCase();
                    this.sectores = [...this.sectoresCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalccpet":
                    search = this.txtSearch.toLowerCase();
                    this.cuentasccpet = [...this.cuentasccpetCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalFuente":
                    search = this.txtSearch.toLowerCase();
                    this.fuentes = [...this.fuentesCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalCpc":
                    search = this.txtSearch.toLowerCase();
                    this.arrayCpc = [...this.arrayCpcCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalPrograma":
                    search = this.txtSearch.toLowerCase();
                    this.programas = [...this.programasCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalProducto":
                    search = this.txtSearch.toLowerCase();
                    this.productos = [...this.productosCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalIndicador":
                    search = this.txtSearch.toLowerCase();
                    this.indicadores = [...this.indicadoresCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;
                
                case "modalBpin":
                    search = this.txtSearch.toLowerCase();
                    this.arrayBpin = [...this.arrayBpinCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                case "modalDetSectorial":
                    search = this.txtSearch.toLowerCase();
                    this.arraySectorial = [...this.arraySectorialCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;
                    
                case "modalPolitica":
                    search = this.txtSearch.toLowerCase();
                    this.politicasPublicas = [...this.politicasPublicasCopy.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }    
        },

        selectItem(option, item) {
            switch (option) {
                case "paa":
                    this.idPaa = item.id;
                    this.codPaa = item.codigo;
                    this.nomPaa = item.descripcion;
                    this.modalidad = item.nombre_modalidad;
                    this.modalPaa = false;
                    this.paa = this.paaCopy;
                    break;

                case "modalSector":
                    this.clearSector();
                    this.codSector = item.codigo;
                    this.nomSector = item.nombre;
                    this.modalSectores = false;
                    this.sectores = this.sectoresCopy;
                    break;
                
                case "modalccpet":
                    this.cuenta = item.codigo;
                    this.modalCuentasCcpet = false;
                    this.cuentasccpet = this.cuentasccpetCopy;
                    break;
                
                case "modalFuente":
                    this.codFuente = item.codigo;
                    this.modalFuentes = false;
                    this.fuentes = this.fuentesCopy;
                    break;

                case "modalCpc":
                    this.cpc = item.codigo;
                    this.modalCpc = false;
                    this.arrayCpc = this.arrayCpcCopy;
                    break;

                case "modalPrograma":
                    this.codProducto = this.codIndicador = this.codBpin = "";
                    this.codPrograma = item.codigo;
                    this.codSubPrograma = item.codigo_subprograma;
                    this.modalPrograma = false;
                    this.programas = this.programasCopy;
                    break;

                case "modalProducto":
                    this.codIndicador = this.codBpin = "";
                    this.codProducto = item.codigo;
                    this.modalProducto = false;
                    this.productos = this.productosCopy;
                    break;

                case "modalIndicador":
                    this.codBpin = "";
                    this.codIndicador = item.codigo;
                    this.modalIndicador = false;
                    this.indicadores = this.indicadoresCopy;
                    break;
                
                case "modalBpin":
                    this.codBpin = item.codigo;
                    this.modalBpin = false;
                    this.arrayBpin = this.arrayBpinCopy;
                    break;

                case "modalDetSectorial":
                    this.codSectorial = item.codigo;
                    this.modalDetalleSectorial = false;
                    this.arraySectorial = this.arraySectorialCopy;
                    break;

                case "modalPolitica":
                    this.codPoliticaPublica = item.codigo;
                    this.modalPoliticaPublica = false;
                    this.politicasPublicas = this.politicasPublicasCopy;
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }
            this.txtSearch = "";
            this.calcularSaldo();
        },

        async calcularSaldo() {
            const formData = new FormData();

            if (this.tipoPresupuesto == 1 || this.tipoPresuDet == 1) {
                if (this.codSeccion == "" || this.medioPago == "" || this.vigGasto == "" || this.cuenta == "" || this.codFuente == "") {
                    return false;
                }
                
                formData.append("action","saldo");
                formData.append("tipoPresupuesto", 1);
                formData.append("codSeccion",this.codSeccion);
                formData.append("medioPago",this.medioPago);
                formData.append("vigGasto",this.vigGasto);
                formData.append("cuenta",this.cuenta);
                formData.append("codFuente",this.codFuente);
            } 
            else if (this.tipoPresupuesto == 2 || this.tipoPresuDet == 2) {
                if (this.codSeccion == "" || this.medioPago == "" || this.vigGasto == "" || this.codFuente == "" || this.codIndicador == "" || this.codBpin == "") {
                    return false;
                }

                formData.append("action","saldo");
                formData.append("tipoPresupuesto", 3);
                formData.append("codSeccion",this.codSeccion);
                formData.append("medioPago",this.medioPago);
                formData.append("vigGasto",this.vigGasto);
                formData.append("cuenta",this.cuenta);
                formData.append("codFuente",this.codFuente);
                formData.append("indicador",this.codIndicador);
                formData.append("bpin",this.codBpin);   
            }

            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.saldo = objData.saldo;
        },
        
        /* Metodos para guardar o actualizar información */
        async save() {
           
            const formData = new FormData();
            formData.append("action","save");
            // formData.append("productos", JSON.stringify(this.productosSelect));

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();

                    // if (objData.status) {
                    //     Swal.fire("Guardado",objData.msg,"success");
                    //     if(objData.id){
                    //         setTimeout(function(){
                    //             window.location.href="plan-planAnualComprasEditar"+'?id='+objData.id;
                    //         },1500);
                    //     }
                    // }
                    // else {
                    //     Swal.fire("Error!",objData.msg,"warning");
                    // }
                }
            });
        },

        /* Formatos para mostrar información */
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = this.formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        formatNumber(number) {
            if (!number) return ""; // Si no hay entrada, retorna vacío
    
            // Elimina caracteres no válidos (excepto números y el punto decimal)
            number = number.replace(/[^0-9.]/g, "");
    
            // Divide la parte entera y decimal
            const [integerPart, decimalPart] = number.split(".");
    
            // Formatear la parte entera con separador de miles
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
            // Si hay parte decimal, la une; si no, devuelve solo la parte entera
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
                : formattedInteger;
        },


        viewFormatNumber: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
        },
        /* enviar informacion excel o pdf */
    },
    computed:{

    }
})
