import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const app = ({
    components:{
        "app-button":Button,
    },
    data() {
        return {
            // Modales
            isModalCuentasBancarias:false,

            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            arrCuentasBancarias: [
                { "nombre": "banco de bogota", "cuenta_bancaria": 350033262 },
                { "nombre": "banco agrario", "cuenta_bancaria": 1111111 },
                { "nombre": "bancolombia", "cuenta_bancaria": 2222222 }
            ],
            objCuentasBancarias:{cuenta_banco:"",nombre:""},
            objConsignaciones:{nombre:"",codigo:""},
            objConsignacion:{
                id_consignacion:"",
                fecha:"",
                concepto:"",
                estado:"",
                detalle:[]
            },
            selectCentroCosto:'',
            arrCentroCostos:[],
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            detalles:[],
            txtNoConsignacion:'',
            txtConcepto:'',
            txtTotal:0,
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            intTipoPagina:0,
            strGuardado:"",


            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroConsignacion:'',
            filtroConcepto:'',
            strEstado:"",
            arrEstados:[],

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],
            strBuscar:"",
        }
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPagina = Number(intPageVal);
        if (intPageVal == 3) {
            this.getSearch();
        } else if (intPageVal == 2) {
            this.getDatos();
        } else {
            this.iterar()
            this.getCentroCostos();
        }
    },
    methods: {
        /** The header values the user can change in Ver, to compare with the saved ones. */
        valoresEditables:function(){
            return { fecha: this.objConsignacion.fecha, concepto: this.objConsignacion.concepto };
        },
        iterar: function () {
           
        },
        async getCentroCostos(){

            const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/getDatosIniciales");
            const data = await response.json();

            this.arrCentroCostos=data;

        },
        
        add:function(){
            /* if(this.txtValorSinFormato <= 0 || this.txtValorSinFormato ==""){
                Swal.fire("Atención!","Debe agregar un valor mayor a cero.","warning");
                return false;
            } */
            
            const selectCentroCosto = this.selectCentroCosto;
            this.detalles.push({
                
                cc:this.selectCentroCosto,
                nombre_centro: this.arrCentroCostos.filter(function(e){return e.id_cc == selectCentroCosto})[0]['nombre'],
                consignacion:this.txtNoConsignacion,
                cuentabancaria:this.objCuentasBancarias.cuenta_banco,
                banco:this.objCuentasBancarias.nombre,
                cuentacontable:this.objCuentasBancarias.cuenta,
                tercero:this.objCuentasBancarias.tercero,
                valor: Number (this.valor),
                valor_formato: formatNumber(Number(this.valor))
            })
           
            
            this.txtNoConsignacion = ''
            this.selectCentroCosto = ''
            this.objCuentasBancarias = ''
            this.valor_formato = ''
            this.txtValorSinFormato = ''

        },
        eliminarFila(index){
            this.detalles.splice(index,1);
        },
        
        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
            this.updateValores(data);
        },
       
        async guardar(){
            const vue = this;
            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("concepto_consignacion", this.txtConcepto);
            formData.append("detalles",JSON.stringify(this.detalles));

              Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    this.isLoading = true;
                    const response = await fetch(base_url+"/tesoreria/traslados/consignaciones/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                permitirSalida();
                                window.location.href=base_url+'/tesoreria/traslados/consignaciones/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    
                    vue.errores = objData.errores;
                }
            });
            
            
        },

        async getSearch(intPagina=1,tipoBusqueda="buscar"){
            this.intPagina=intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("buscar", this.strBuscar);
            formData.append("tipo", tipoBusqueda);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("No_consignacion", this.filtroConsignacion);
            formData.append("concepto_consignacion", this.filtroConcepto);
            formData.append("estado",this.strEstado);
            

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            
            this.arrData=objData.data;
            this.intInicioPagina=objData.start_page;
            this.intTotalBotones=objData.limit_page;
            this.intTotalPaginas=objData.total_pages;
            this.intTotalResultados = objData.total_records;
        
            
            this.getBotones();
            //this.isLoading = false;

        },
        
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem: function({...data},type=""){
            if(type =="bancos"){
                this.objCuentasBancarias=data;
                this.isModalCuentasBancarias = false;
            }


        },

        async anular(data){ 
            const idConsignacion = (typeof data === "object" && data !== null) ? data.id_consignacion : (data || this.objConsignacion.id_consignacion || this.intConsecutivo);
            if (!idConsignacion || this.objConsignacion.estado !== 'S') return;

            Swal.fire({
                title:"¿Estás segur@ de anular?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id_consignacion", idConsignacion);

                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/anular",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;

                    if(objData.status){
                        this.objConsignacion.estado = 'N';
                        Swal.fire("Anulado", objData.msg, "success");
                        setTimeout(() => {
                            this.viewEdit(idConsignacion);
                        }, 1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
                        
        },

        viewEdit:function(id){
            window.location.href=base_url+'/tesoreria/traslados/consignaciones/ver/'+id;
            
        },

        
        getDatos:async function(){
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.objConsignacion = objData.data; 
                this.detalles = objData.data.detalle;
                this.intConsecutivo=this.objConsignacion.id_consignacion;
                this.arrConsecutivos= objData.consecutivos;
                this.strGuardado = huella(this.valoresEditables());

            }else{
                console.log(objData.msg);
            }
            
        },
        
        nextItem:async function(type){
            if(!(await confirmarDescartar(this.hayCambios))){
                this.objConsignacion.id_consignacion = this.intConsecutivo;
                return;
            }
            permitirSalida();
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(e => e.id == id);

            if(index === -1)return;
            
            if(type=="next" && this.arrConsecutivos[index + 1]){
                id = this.arrConsecutivos[index + 1].id;
            }else if(type=="prev" && this.arrConsecutivos[index - 1]){
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href=base_url+'/tesoreria/traslados/consignaciones/ver/' +id;
            
        },

        async updateCabecera(data){
             Swal.fire({
                title:"¿Estás segur@ de actualizar la información?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    const vue = this;
                    const formData = new FormData();
                    
                    formData.append("id_consignacion", this.objConsignacion.id_consignacion);
                    formData.append("fecha", this.objConsignacion.fecha);
                    formData.append("concepto", this.objConsignacion.concepto);
                    formData.append("id_comp", this.objConsignacion.id_comp);
                    formData.append("id_consignacioncab", this.objConsignacion.detalle[0].id_consignacioncab);
                    
                    this.isLoading = true;
                    const response = await fetch(base_url+"/tesoreria/traslados/consignaciones/updateCabecera",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
                                     
                    if(objData.status){
                        this.strGuardado = huella(this.valoresEditables());
                        Swal.fire("Actualizado", objData.msg, "success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    
                }
            });
        },

        pdf:function(){
            window.open(base_url+"/tesoreria/traslados/consignaciones/pdf/"+this.objConsignacion.id_consignacion, '_blank');
        }
    },
    computed: {
        /**
         * Ver: the date or the concept differ from the saved ones. Crear: the user
         * entered something (today's date does not count).
         */
        hayCambios(){
            if(this.intTipoPagina === 2){
                return this.strGuardado !== "" && huella(this.valoresEditables()) !== this.strGuardado;
            }
            if(this.intTipoPagina === 3){
                return false;
            }
            return this.txtConcepto.trim() !== "" || this.detalles.length > 0 || this.txtNoConsignacion !== "" || this.selectCentroCosto !== "" || !!this.objCuentasBancarias?.cuenta_banco || this.valor_formato !== "";
        },
        mostrarFecha: function () {
            return this.strFecha;
        },
        total(){
            let suma = 0;
            this.detalles.forEach(item => {
                suma+= Number(item.valor);
            });
            return suma;
        }
    }
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
