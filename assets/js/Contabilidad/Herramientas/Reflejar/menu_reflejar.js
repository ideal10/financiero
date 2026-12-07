import Button from "../../../Components/button.js";

const { reactive } = window.Vue;
const app = ({
    components: {
        "boton": Button,
    },
    data() {
        return {
            isLoading: false,
        };
    },
    computed: {},
    mounted() {},
    methods: {},
});

const App = Vue.createApp(app);
App.mount("#myapp");
