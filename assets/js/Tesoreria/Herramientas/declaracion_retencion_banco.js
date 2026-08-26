import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, openWindow } from "../../utils/generales.js";

const app = {
    components:{
        "app-button":Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            isLoading:false,
            isModal:false,
            txtFechaInicial:new Date(new Date().setDate(1)).toISOString().split("T")[0],
            txtFechaFinal:new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0).toISOString().split("T")[0],
            txtTitle:"Imprimir reportes",
            txtBtn:"Imprimir",
            selectDestino:"",
            selectTipo:"T",
            selectRetenciones:"",
            selectPrint:1,
            selectExcel:1,
            selectMode:1,
            html:"",
            arrData:[],
            arrDataCopy:[],
            arrRetenciones:[],
            arrInfo:[],
            arrExportData:[],
            txtTotal:0,
            txtCuentas:0,
            txtTotalLetras:"",
            arrDestinos:{
                "T":"Todo",
                "":"Otros",
                "N":"Nacional",
                "D":"Departamental",
                "M":"Municipal",
                "NO":"Nomina"
            },
        };
    },

    mounted(){
        this.getData();
    },

    methods: {
        getData: async function(){
            const vueContext = this;
            const formData = new FormData();
            formData.append("action","get");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("destino",this.selectDestino);
            formData.append("tipo",this.selectTipo);
            formData.append("retenciones",this.selectRetenciones);
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Herramientas/DeclaracionRetenciones/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            this.filter();
            this.isLoading = false;
        },

        filter:function(){
            const vueContext = this;
            this.arrDataCopy = this.arrData.filter(function(e){
                if(vueContext.selectDestino == "T" && vueContext.selectTipo == "T"){
                    return e;
                }else if(vueContext.selectDestino == "T" && vueContext.selectTipo != "T"){
                    return vueContext.selectTipo == e.sigla;
                }else if(vueContext.selectDestino != "T" && vueContext.selectTipo != "T"){
                    return e.destino == vueContext.selectDestino &&
                    vueContext.selectTipo == e.sigla;
                }else if(vueContext.selectDestino != "T" && vueContext.selectTipo == "T"){
                    return e.destino == vueContext.selectDestino &&
                    vueContext.selectTipo == e.todo;
                }
            });

            this.$refs.tableData.innerHTML = "";
            this.txtTotal = 0;
            this.txtTotalLetras = "";
            this.txtCuentas = 0;
            this.arrRetenciones = [];
        },

        add:function(){
            const vueContext = this;
            const arrSelectRet = this.selectRetenciones.split("-");
            if(this.selectRetenciones == ""){
                this.arrRetenciones = [...this.arrDataCopy];
            }else{
                if(vueContext.arrRetenciones.length > 0){
                    let flag = true;
                    for (let i = 0; i < vueContext.arrRetenciones.length; i++) {
                        const element = this.arrRetenciones[i];
                        
                        if(element.codigo == arrSelectRet[1] && element.sigla == arrSelectRet[0]){
                            flag = false;
                            break;
                        }
                    }
                    if(flag){
                        this.arrRetenciones.push(
                            vueContext.arrDataCopy.filter(e=>e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                        );
                    }
                }else{
                    this.arrRetenciones.push(
                        vueContext.arrDataCopy.filter(e=>e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                    );
                }
            }
            this.calcular();
        },

        del:function(codigo){
            let index = this.arrRetenciones.findIndex(e=>e.codigo == codigo);
            this.arrRetenciones.splice(index,1);
            this.calcular();
        },

        calcular: async function(){
            const vueContext = this;
            if(vueContext.arrRetenciones.length > 0){
                const formData = new FormData();
                formData.append("tipo","banco");
                formData.append("fecha_inicial",this.txtFechaInicial);
                formData.append("fecha_final",this.txtFechaFinal);
                formData.append("destino",this.selectDestino);
                formData.append("data",JSON.stringify(this.arrRetenciones));
                this.isLoading = true;
                const response = await fetch(base_url+"/Tesoreria/Herramientas/DeclaracionRetenciones/calcular",{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;
                this.arrInfo = objData.data;

                this.arrInfo = objData.data;
                this.arrExportData = {
                    "total_cuentas":objData.data.total_cuentas,
                    "total_valor":objData.data.total_valor,
                    "total_valor_letras":objData.data.total_valor_letras,
                    "banco":objData.banco,
                    "banco_det":objData.banco_det
                }
                this.$refs.tableData.innerHTML = objData.html;
                this.$refs.tableDataBanco.innerHTML = objData.html_bancos;
                this.txtTotal = this.arrInfo.total_valor;
                this.txtTotalLetras = this.arrInfo.total_valor_letras;
                this.txtCuentas = this.arrInfo.total_cuentas;
            }else{
                this.$refs.tableData.innerHTML = "";
                this.txtTotal = 0;
                this.txtTotalLetras = "";
                this.txtCuentas = 0;
            }
        },

        exportData:function(){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=base_url+"/tesoreria/herramientas/declaracion-retenciones/exportar";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("tipo",this.selectMode == 1 ? "pdf" : "excel");
            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("type",this.selectMode == 1 ? this.selectPrint : this.selectExcel);
            addField("documento","banco");
            addField("nombre_destino",this.arrDestinos[this.selectDestino]);
            addField("destino",this.selectDestino);
            addField("data",JSON.stringify(this.arrRetenciones));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        }
    }
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
