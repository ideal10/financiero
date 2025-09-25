const app = {
    components:{
        
    },
    data() {
        return {
            isLoading: false,
            isFinalizar:false,
            strFecha:new Date().toISOString().split("T")[0],
            selectActo:"",
            intValorActo:0,
        }
    },
    mounted() {
        
    },
    methods: {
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
    },
    computed:{
        
    }
}
Vue.createApp(app).mount("#myapp");
