/**
 * RETIRED: nothing loads this file since ccp-rrp-buscar.php forwards to
 * presupuesto/procesos/registro-presupuestal/buscar
 * (assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_buscar.js).
 * Kept only as a record.
 */
const URL ='presupuesto_ccpet/controllers/RegistroPresupuestalController.php';
const URLEXPORT = 'presupuesto_ccpet/controllers/RegistroPresupuestalExportController.php';

var app = new Vue({
    el:"#myapp",
    data(){
        return {
            isLoading:false,
            isModalCuenta:false,
            isModalMedioDePago:false,
            isModal:false,
            isSsf:false,
            isModalReversar:false,
            arrdata: [],  
            arrFullData: [],
            txtSearch:"",
            txtResultados:"",
            txtSearchIngreso:"",
            //variable por consecutivo
            txtRp:"",
            txtId:"",
            strBuscar:"",
            intVigencia:"",
            intValor:"",
            intSaldo:"",
            strNombre:"",
            strDocumento:"",
            strFecha:new Date().toISOString().split("T")[0],
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],

            arrBotones:[],
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,

            estado: "",
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getSearch(1,"placas");
        }
    },
    methods:{
        getSearch:async function (intPagina=1){
            this.paginaActual = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("buscar",this.txtSearch);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("Id",this.txtId);
            formData.append("Rp",this.txtRp);
            formData.append("limite_pagina",this.selectPorPagina);
            formData.append("pagina_actual",this.paginaActual);
            formData.append("estado_actual",this.estado);
            this.isLoading = true;
            console.log(URL);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrdata = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.arrFullData = objData.full_data;
            this.getBotones();
            this.txtResultados = this.arrFullData.length;
            this.isLoading = false;

        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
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

        exportData:function(type=1){
            if(app.arrFullData.length == 0){
                Swal.fire("Atención!", "No puede exportar sin datos","warning")
                return false

            }

			const form = document.createElement("form");
			form.method ="post";
			form.target="_blank";
			form.action=URLEXPORT;

			function addField(name,value){
				const input = document.createElement("input");
				input.type="hidden";
				input.name=name;
				input.value = value;
				form.appendChild(input);
			}

			addField("action",type == 1 ? "pdf" : "excel");
			addField("data",JSON.stringify(this.arrFullData));
			document.body.appendChild(form);
			form.submit();
			document.body.removeChild(form);
		},

        anular: function(item) {
            if (item.puede_anular == 0) {
                Swal.fire("Acción no permitida", "No se puede anular, ya tiene detalle relacionado", "warning");
                return;
            }
        
            Swal.fire({
                title: "¿Estás segur@ de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar"
            }).then(async function(result) {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("action", "anular");
                    formData.append("consvigencia", item.consvigencia);
                    formData.append("vigencia", item.vigencia);
                    app.isLoading = true;
                    const response = await fetch(URL, { method: "POST", body: formData });
                    const objData = await response.json();
                    app.isLoading = false;
                    if (objData.status) {
                        app.getSearch(1, "buscar");
                        Swal.fire("Estado actualizado", objData.msg, "success");
                    } else {
                        Swal.fire("Error", objData.msg, "error");
                    }
                } else {
                    app.getSearch(1, "buscar");
                }
            });
        }
        
 

    },
    
    watch: {
        txtSearch(newVal) {
            if (newVal.length === 0 || newVal.length >= 1) {
                this.getSearch(1);
            }
        },
        txtRp(newVal) {
            if (newVal.length === 0 || newVal.length >= 1) {
                this.getSearch(1);
            }
        },
        txtId(newVal) {
            if (newVal.length === 0 || newVal.length >= 1) {
                this.getSearch(1);
            }
        }
}

})