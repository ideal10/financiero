import Button from "../../Components/button.js";
const app = {
    components:{
        "app-button":Button,
    },
    data() {
        return {
            vue:"",
            //Otros
            isLoading:false,

            //Modales
            isModalSolicitudes:false,
            isModalIndicadores:false,
            isModalFuentes:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",
            strSector:"",
            strPrograma:"",
            strTipoBusqueda:"",

            //Variables
            intConsecutivo:"",
            intValor:0,
            intSolicita:"",
            strEstado:"S",
            strObjeto:"",
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrIndicadores:[],
            arrFuentes:[],
            arrProyectos:[],
            objSolicitud:{codigo:"",fecha_solicitud:"",fecha_vencimiento:"",detalle:[],total:0},
            strFecha:new Date().toISOString().split("T")[0],
            
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
    },
    methods: {

        save:async function(){
            const vueObj = this;
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const obj = {
                        consecutivo:vueObj.intConsecutivo,
                        pdt:vueObj.objSector.pdt_id,
                        fecha_solicitud:vueObj.strFecha,
                        fecha_vencimiento: vueObj.strFechaVencimiento,
                        solicita:vueObj.intSolicita,
                        objeto:vueObj.strObjeto,
                        detalle:vueObj.arrDetalle,
                        total:vueObj.totalValor,
                    }

                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        if(objData.errores){
                            vueObj.errores = objData.errores;
                        }else{
                            vueObj.errores =[];
                        }
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatosIniciales");
            const objData = await response.json();
            this.arrAreas = objData.areas;
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos =  objData.consecutivos;
                this.arrDetalle = data.detalle;
                this.arrAreas = objData.areas;
                this.intConsecutivo = data.id;
                this.intSolicita = data.solicita;
                this.strFecha = data.fecha_solicitud;
                this.strFechaVencimiento = data.fecha_vencimiento;
                this.strObjeto = data.objeto;
                this.objSector.pdt_id = data.pdt_id;
                
            }else{
                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getDetalle:function(type,data){
            if(type=="indicadores"){
                this.arrIndicadores = data.indicadores;
                this.isModalIndicadores = true;
            }else if(type=="fuentes"){
                this.arrFuentes = data.indicador.fuentes;
                this.isModalFuentes = true;
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="solicitudes_proyecto"){
                this.objSolicitud = data;
                this.isModalSolicitudes = false;
            }else if(type=="indicadores"){
                this.arrProyectos = [];
                const detalle = this.objSolicitud.detalle;
                const index = detalle.findIndex(function(e){
                    return e.codigo_producto == data.codigo.substring(0,7);
                });
                detalle[index].indicador.codigo = data.codigo;
                detalle[index].indicador.nombre = data.nombre;
                detalle[index].indicador.unidad = data.unidad;
                detalle[index].indicador.bpin = data.bpin;
                detalle[index].indicador.fuentes = data.fuentes;

                detalle.forEach(e => {
                    if(e.indicador.codigo != ""){
                        this.arrProyectos.push(e.indicador);
                    }
                });
                
                this.isModalIndicadores = false;
            }else if(type=="fuentes"){
                const detalle = this.objSolicitud.detalle;
                const index = detalle.findIndex(function(e){
                    return e.indicador.codigo == data.indicador;
                });

                detalle[index].indicador.codigo_fuente = data.codigo;
                detalle[index].indicador.nombre_fuente = data.nombre;
                this.isModalFuentes = false;
            }
        },

        addItem:function(){
            const vue = this;
            if(this.objSector.codigo == "" || this.objPrograma.codigo == "" || this.objProducto.codigo == ""){
                Swal.fire("Atención!","Debe asignar un sector, programa y producto para agregar el detalle");
                return false;
            }

            if(this.intValor <= 0 || this.intValor == "" ){
                Swal.fire("Atención!","La cantidad no puede ser menor o igual a 0","warning");
                return false;
            }

            let validarDetalle = this.arrDetalle.filter(function(e){
                return e.codigo_sector == vue.objSector.codigo && e.codigo_programa == vue.objPrograma.codigo && e.codigo_producto == vue.objProducto.codigo;
            });

            if(validarDetalle.length > 0){
                Swal.fire("Atención!","Este producto ya fue agregado, intente con otro.","warning");
                return false;
            }

            let obj = {
                "codigo_sector":this.objSector.codigo,
                "codigo_programa":this.objPrograma.codigo,
                "codigo_producto":this.objProducto.codigo,
                "nombre_sector":this.objSector.nombre,
                "nombre_programa":this.objPrograma.nombre,
                "nombre_producto":this.objProducto.nombre,
                "valor":this.intValor,
            }
            this.arrDetalle.push(JSON.parse(JSON.stringify(obj)));
        },

        delItem:function(data){
            let index = this.arrDetalle.findIndex(function(e){
                return e.codigo_sector == data.codigo_sector && e.codigo_programa == data.codigo_programa && e.codigo_producto == data.codigo_producto;
            });
            this.arrDetalle.splice(index,1);
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id
        },

        changeStatus:function(id){
            const vueObject = this;
            Swal.fire({
                title:"¿Estás seguro de anular?",
                text:"Tendrás que volverlo a hacer...",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id",id);
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/changeEstado",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        vueObject.getSearch();
                        Swal.fire(objData.msg,"","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueObject.getSearch();
                }
            });

        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id;
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },

        formatCodigo:function(codigo, patron, separador = ".") {
            let posicion = 0;
            let resultado = [];

            for (let longitud of patron) {
                resultado.push(codigo.substr(posicion, longitud));
                posicion += longitud;
            }

            return resultado.join(separador);
        }
    },
    computed:{
        totalValor:function(){
            let total = 0;
            this.objSolicitud.detalle.forEach(e => {
                total+=parseFloat(e.valor);
            });
            return total;
        },
    }
};
Vue.createApp(app).mount("#myapp");
