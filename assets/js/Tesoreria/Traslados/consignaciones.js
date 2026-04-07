import Button from "../../Components/button.js";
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
            selectCentroCosto:'',
            arrCentroCostos:[],
            txtValor:'',
            txtValorSinFormato:'',
            detalles:[],
            txtNoConsignacion:'',
            txtConcepto:'',
            txtTotal:0,
            errores:{},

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
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {

        } else if (intPageVal == 2) {

        } else {
            this.iterar()
        }

        this.getCentroCostos();
    },
    methods: {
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
                valor:this.txtValor,
            })
           
            this.txtConcepto = ''
            this.txtNoConsignacion = ''
            this.selectCentroCosto = ''
            this.objCuentasBancarias = ''
            this.txtValor = ''
            this.txtValorSinFormato = ''

        },
        eliminarFila(index){
            this.detalles.splice(index,1);
        },
       
        async guardar(){
            const vue = this;
            const formData = new FormData();
            /*const data = {
                "fecha":(this.strFecha),
                "conceptoconsignacion":(this.txtConcepto),
                "detalles":(this.detalles),

            }*/
            formData.append("fecha",this.strFecha);
            formData.append("conceptoconsignacion", this.txtConcepto);
            formData.append("detalles",JSON.stringify(this.detalles));
            
            const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/guardar",{method:"POST",body:formData});
            const objData = await response.json();
            

            if(!objData.status){
                this.errores =objData.errores;
                alert(objData.msg);
                return;
            }else{
                this.errores = {};
                alert(objData.msg);
            }
            
            vue.errores = objData.errores;
            
        },

        async getSearch(intPagina=1,tipoBusqueda="buscar"){
            this.intPagina=intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("buscar", this.strBuscar);
            formData.append("tipo", tipoBusqueda);

            const response = await fetch(base_url+"/Tesoreria/Traslados/Consignaciones/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();

            this.arrData=objData.data;
            this.intInicioPagina=objData.start_page;
            this.intTotalBotones=objData.limit_page;
            this.intTotalPaginas=objData.total_pages;
    
    
            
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

        


    },
    computed: {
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
App.mount("#myapp");