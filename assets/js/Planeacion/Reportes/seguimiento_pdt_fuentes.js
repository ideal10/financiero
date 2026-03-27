import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
const app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,

            //Variables
            selectSectores:[],
            selectProgramas:[],
            selectProductos:[],
            selectIndicadores:[],
            selectMetas:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[],
            arrIndicadores:[],
            arrMetas:[],
            arrPdts:[],
            arrVigencias:[],
            arrLineas:[],
            arrDetalle:[],
            intPdt:"",
            intLinea:"",
            intVigencia:new Date().getFullYear(),
        }
    },

    async mounted() {
        this.getDatosIniciales();
    },

    methods: {

        getDatosIniciales:async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Reportes/SeguimientoPdt/getDatosIniciales");
            const objData = await response.json();
            this.isLoading = false;
            this.arrPdts = objData.pdts;
            this.arrSectores = objData.sectores;
            this.arrProgramas = objData.programas;
            this.arrProductos = objData.productos;
            this.arrIndicadores = objData.indicadores;
            this.arrMetas = objData.metas;
        },

        getVigencias: async function() {
            let indice = this.arrPdts.findIndex(item => item.id === this.intPdt);
            let vigenciaInicial = parseInt(this.arrPdts[indice].vigencia_inicial);
            this.arrVigencias = [
                {
                    periodo:vigenciaInicial,
                    fisico:[
                        "Ejecución física",
                        "Avance físico",
                        "Explicación",
                    ],
                    financiero:[
                        "Compromisos",
                        "Obligaciones",
                        "Pagos",
                        "Avance",
                        "Explicación",
                    ],
                },
                {
                    periodo:vigenciaInicial + 1,
                    fisico:[
                        "Ejecución física",
                        "Avance físico",
                        "Explicación",
                    ],
                    financiero:[
                        "Compromisos",
                        "Obligaciones",
                        "Pagos",
                        "Avance",
                        "Explicación",
                    ],
                },
                {
                    periodo:vigenciaInicial + 2,
                    fisico:[
                        "Ejecución física",
                        "Avance físico",
                        "Explicación",
                    ],
                    financiero:[
                        "Compromisos",
                        "Obligaciones",
                        "Pagos",
                        "Avance",
                        "Explicación",
                    ],
                },
                {
                    periodo:vigenciaInicial + 3,
                    fisico:[
                        "Ejecución física",
                        "Avance físico",
                        "Explicación",
                    ],
                    financiero:[
                        "Compromisos",
                        "Obligaciones",
                        "Pagos",
                        "Avance",
                        "Explicación",
                    ],
                },
            ];
        },

        generar: async function(){
            if(this.intPdt == ""){
                Swal.fire("Atención!","debe seleccionar el plan de desarrollo territorial.","warning");
                return false;
            }

            let arrSectoresOpciones = this.selectSectores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProgramasOpciones = this.selectProgramas.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProductosOpciones = this.selectProductos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrIndicadoresOpciones = this.selectIndicadores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrMetasOpciones = this.selectMetas.map(function(e){return `'${e.split("-")[0]}'`})

            const obj = {
                "pdt":this.intPdt,
                "vigencia":this.intVigencia,
                "sectores":arrSectoresOpciones,
                "programas":arrProgramasOpciones,
                "productos":arrProductosOpciones,
                "indicadores":arrIndicadoresOpciones,
                "metas":arrMetasOpciones,
            }

            const formData = new FormData();
            formData.append("data",JSON.stringify(obj));
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Reportes/SeguimientoPdtFuentes/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrDetalle = objData;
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
        },

        cleanFiltroInversion:function(tipo="sector"){
            if(tipo=="sector"){
                this.selectProgramas = [];
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="programas"){
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="productos"){
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="indicadores"){
                this.selectMetas=[];
            }
        },

        exportData:function(){
            if(this.intPdt == ""){
                Swal.fire("Atención!","debe seleccionar el plan de desarrollo territorial.","warning");
                return false;
            }

            let arrSectoresOpciones = this.selectSectores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProgramasOpciones = this.selectProgramas.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProductosOpciones = this.selectProductos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrIndicadoresOpciones = this.selectIndicadores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrMetasOpciones = this.selectMetas.map(function(e){return `'${e.split("-")[0]}'`})

            const obj = {
                "pdt":this.intPdt,
                "vigencia":this.intVigencia,
                "sectores":arrSectoresOpciones,
                "programas":arrProgramasOpciones,
                "productos":arrProductosOpciones,
                "indicadores":arrIndicadoresOpciones,
                "metas":arrMetasOpciones,
                "vigencias":this.arrVigencias,
            }

            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/Planeacion/Reportes/SeguimientoPdt/excel";
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("data",JSON.stringify(obj));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
    computed:{
        vigenciasSeleccionadas:function(){
            const vigencias = this.arrVigencias;
            const detalle = this.arrDetalle;
            const periodos = detalle.length > 0 ? detalle[0].meta.periodos : [];
            const resultado = [];
            periodos.forEach(e => {
                resultado.push(vigencias.filter(function(v){return e == v.periodo})[0]);
            });
            return resultado;
        },

        filterProgramas:function(){
            const selected = this.selectSectores;
            const arrData = this.arrProgramas;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.sector){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterProductos:function(){
            const selected = this.selectProgramas;
            const arrData = this.arrProductos;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.programa){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterIndicadores:function(){
            const selected = this.selectProductos;
            const arrData = this.arrIndicadores;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.producto){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterMetas:function(){
            const selected = this.selectIndicadores;
            const arrData = this.arrMetas;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.indicador){ filtro.push(det); }
                })
            });
            return filtro;
        },
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
