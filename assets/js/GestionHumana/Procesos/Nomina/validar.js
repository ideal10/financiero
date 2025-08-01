const URL ='gestion_humana/nomina/controllers/ValidarController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            arrLiquidaciones:[],
            arrNeto:[],
            arrDet:[],
            txtEstado:"",
            selectLiquidacion:"",
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Validar/Validar/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLiquidaciones = objData;
        },
        getEdit:async function(){
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",app.selectLiquidacion);
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Validar/Validar/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const detalle = objData.data.detalle;
                this.arrNeto = detalle.neto;
                this.arrDet = detalle.liquidacion;
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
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
    },
})
