const URL = 'planeacion/planCompras/editar/plan-editarPlanAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el:"#myapp",
    props:{
        intId:0,
        intDias:0,
        intMeses:0,
        intValorEstimado:0,
        intValorEstimadoActual:0,
        intModalidad:0,
        strDescripcion:'',
        strContacto:'',
        strCargo:'',
        strBuscar:'',
        dateFechaInicio:'',
        dateFechaRegistro:'',
        selectReqVigenciaFutura:'',
        selectEstadoVigenciaFutura:'',
        isModalProductos: false,
        arrModalidades:[],
        arrProductos:[],
        arrFuentes:[],
        arrModalProductos:[]
    },
    async mounted(){
        await this.getCompra(); 
    },
    methods:{
        getCompra: async function(){
            this.id = new URLSearchParams(window.location.search).get('id');
            if(this.id > 0){
                const formData = new FormData();
                formData.append("id",this.id);
                formData.append("action","getCompra");
                const response = await fetch(URL,{method:'POST',body:formData});
                const objData = await response.json();
                if(objData.status){
                    const data = objData.data;
                    this.intDias = data.duracionest.dias;
                    this.intMeses = data.duracionest.meses;
                    this.intValorEstimado = data.valortotalest;
                    this.intValorEstimadoActual = data.valorestvigactual;
                    this.intModalidad = data.modalidad;
                    this.strDescripcion = data.descripcion;
                    this.strContacto = data.contacto_respon.nombre;
                    this.strCargo = data.contacto_respon.cargo;
                    this.selectReqVigenciaFutura = data.requierevigfut;
                    this.selectEstadoVigenciaFutura = data.estadovigfut;
                    this.dateFechaInicio = data.fechaestinicio;
                    this.dateFechaRegistro = data.fecharegistro;
                    this.arrModalidades = data.modalidades;
                    this.arrProductos = data.productos;
                    this.arrFuentes = data.fuentes;
                    console.log(data);
                }else{
                    console.log(objData.msg);
                }
            }else{
                window.location.href="plan-plancomprasbuscar"
            }
        },
        search: async function(option){
            if(this.strBuscar != ""){
                let formData = new FormData()
                formData.append("strSearch",this.strBuscar);
                formData.append("action","search");
                formData.append("option",option);
                const response = await fetch(URL,{method:'POST',body:formData});
                const objData = await response.json();

                if(objData.status){
                    if(option="producto") this.arrModalProductos = objData.data;
                    
                    console.log(objData.data);
                }else{
                    console.log(objData.msg);
                }
            }
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        }
    }
})