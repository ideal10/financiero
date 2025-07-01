var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,

            //Variables
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        
    },
    methods: {

    },
})
