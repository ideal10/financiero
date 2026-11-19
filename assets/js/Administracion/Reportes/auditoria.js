import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;

const app = ({
    components:{
        "app-button":Button,
        "multiselect": Multiselect,
    },
    data() {
        return {
            isLoading:false,
            isModalAuditoria:false,
            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            modulo:'',
            accion:'',
            funcion:'',
            usuario:'',
            consecutivo:'',
            arrModulos:[],
            arrUsuarios:[],
            arrAcciones:[],
            arrFunciones:[],
            arrExportData:[],
            arrDetalle:{
                "auditoria":{
                    "cabecera":[],
                    "detalle":{
                        "columnas":[],
                        "contenido":[]
                    }
                }
            },
            arrIndicadores:{
                totalAcciones:0,
                moduloActivo:null
            },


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
            this.getSearch();
        }
        this.getModulos();
        //this.getAcciones();
        //this.getFunciones();
        
    },
    methods: {
        iterar: function () {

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
            formData.append("modulo", this.modulo);
            //formData.append("accion", this.accion);
            formData.append("funcion", this.funcion);
            formData.append("usuario",this.usuario);
            formData.append("consecutivo",this.consecutivo);
            

            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getReporteAuditoria",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            
            this.arrData=objData.data.data;
            this.intInicioPagina=objData.data.start_page;
            this.intTotalBotones=objData.data.limit_page;
            this.intTotalPaginas=objData.data.total_pages;
            this.intTotalResultados = objData.data.total_records;

        
            if(objData.status){
                this.arrData = objData.data.data; 
            }else{
                console.log(objData.data.msg);
            }
            
            this.getBotones();
            //this.getIndicadores();
        },

        
        async getModulos(){
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getModulos");
            const objData = await response.json();


            if(objData.status){
                this.arrModulos = objData.data; 
            }else{
                console.log(objData.msg);
            }


        },

        async getAcciones(){
            
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getAcciones");
            const objData = await response.json();
            

            if(objData.status){
                this.arrAcciones = objData.data; 
            }else{
                console.log(objData.msg);
            }

        },

        async getFunciones(){
            const formData = new FormData();
            formData.append("modulo", this.modulo);
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getFunciones",{method:"POST",body:formData});
            const objData = await response.json();
            
            
            if(objData.status){
                this.arrFunciones = objData.data; 
            }else{
                console.log(objData.msg);
            }

        },

        cambiarModulo(){
            this.getFunciones();
        },

        async view(id){
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getDetalle/"+id);
            const objData = await response.json();
            this.arrDetalle = objData;
            this.isModalAuditoria = true;
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        exportData:function(){
            let urlExport =base_url+"/administracion/reportes/auditoria-excel";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },      
        
        exportPdf:function(){
            let urlExport =base_url+"/administracion/reportes/auditoria-pdf";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        showTab:function(tab){
            let tabs = this.$refs.tabla.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },

        formatonumero: function(valor){
         return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        async getIndicadores(){

            const formData = new FormData();
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("modulo", this.modulo);
            formData.append("accion", this.accion);
            formData.append("usuario",this.usuario);
            

            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Reportes/Auditoria/getIndicadores",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

        
            if(objData.status){
                this.arrIndicadores = objData.data.data; 
            }else{
                console.log(objData.data.msg);
            }
        },
     
    },
    computed: {
        mostrarFecha: function () {
            return this.strFecha;
        }
        
    }
})
const App = Vue.createApp(app);
App.mount("#myapp");
