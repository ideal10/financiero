const URL ='tesoreria/otros_tributos/crear/teso-ingresosOtrosTributosCrear.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            selectTipo:1,
            selectTerceros:2,
            selectSimple:"S",
            selectConcepto:"",
            intIdConsecutivo:0,
            intResults:0,
            strSearch:"",
            arrConceptos:[],
            arrModalCuentas:[]
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            let formData = new FormData();
            formData.append("action","get");
            formData.append("search",this.strSearch);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.intIdConsecutivo = objData.consecutivo;
            this.arrConceptos = objData.conceptos;
            this.selectConcepto = this.arrConceptos[0]['codigo'];
            this.arrModalCuentas = objData.modal_cuentas.data;
            this.intResults = objData.modal_cuentas.results;
            console.log(objData);
        },
        search: async function(option=""){
            let search = "";
            if(option=="modal_cuenta")search = this.strSearch;
            let formData = new FormData();
            formData.append("action","search");
            formData.append("search",this.strSearch);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrModalCuentas = objData.modal_cuentas.data;
            this.intResults = objData.modal_cuentas.results;
        },
        selectItem: async function(item,type){

        },
        addProducto: async function(){

        },
        delProducto: function(item){

        },
        save:async function(){

        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        validInteger:function(valor){
            valor = new String(valor);
            if(valor.includes(".") || valor.includes(",")){
                Swal.fire("Error","La cantidad debe ser un número entero.","error");
            }
        }
    },
    computed:{

    }
})
