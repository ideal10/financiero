<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");

?>

<html lang="en">
    <head>
        <meta charset="utf-8"/>
        <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>:: IDEAL 10 - Presupuesto</title>
        <link href="favicon.ico" rel="shortcut icon"/>

        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js"></script>
        <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>

        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <style>
            [v-cloak]{
                display : none;
            }

            label{
                font-size:13px;
            }

            input{
                height: calc(1em + 0.6rem + 0.5px) !important; 
                font-size: 14px !important; 
                /* margin-top: 4px !important; */
            }

            /* pretty radio */
            label > input[type="radio"] {
                display: none;
            }
            label > input[type="radio"] + *::before {
            content: "";
            display: inline-block;
            vertical-align: bottom;
            width: 1rem;
            height: 1rem;
            margin-right: 0.3rem;
            border-radius: 50%;
            border-style: solid;
            border-width: 0.1rem;
            border-color: gray;
            }
            label > input[type="radio"]:checked + * {
            color: teal;
            }
            label > input[type="radio"]:checked + *::before {
            background: radial-gradient(teal 0%, teal 40%, transparent 50%, transparent);
            border-color: teal;
            }

            /* basic layout */
            fieldset {
            margin: 20px;
            max-width: 400px;
            }
            label > input[type="radio"] + * {
            display: inline-block;
            padding: 0.5rem 1rem;
            }
        </style>

    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>

        <header>
            <table>
                <tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
            </table>
        </header>

        <section id="myapp" v-cloak>
            <nav>
                <table>
                    <tr><?php menu_desplegable("ccpet");?></tr>
                    <tr>
                        <td colspan="3" class="cinta">
                            <img src="imagenes/add.png" onclick="location.href='ejemplo-vue.php'" class="mgbt" title="Nuevo" >

                            <img src="imagenes/guarda.png" @click = "guardarOrdenPresu" title="Guardar" class="mgbt">

                            <a onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

                        </td>
                    </tr>
                </table>
            </nav>
            <article>
                <table class="inicio ancho">

                    <tr>
                        <td class="titulos" colspan="9" >Orden presupuestal </td>
                        <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                    </tr>

                    <tr>
                        
                        <!-- <v-select v-model = "selectedTeam" :options = "teams"></v-select> -->

                        <h1>Vue Select - Vue 3</h1>
                        <!-- <multi-select :options="books" label="title"></-select> -->

                        <!-- <multiselect
                            v-model="value"
                            placeholder="city name?"
                            label="city" track-by="city_ascii"
                            :options="options"
                            :multiple="true"
                            :taggable="true"
                        ></multiselect> -->

                        <multiselect
                            v-model="selectedOutput"
                            :options="outputOptions"
                            :multiple="false"
                            :close-on-select="true"
                            label="name"
                            track-by="name"
                            @input="checkOutput"
                        ></multiselect>

                        <!-- <multiselect v-model="value" :options="options"></multiselect> -->
                        
                        
                    </tr>

                </table>

                
                    
                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>

            </article>
        </section>

        <script type="module" src="./ejemplo-vue.js"></script>
        <script src="Librerias/vue/axios.min.js"></script>
        <!-- <script src="https://cdn.jsdelivr.net/npm/vue-search-select@3.1.2/+esm"></script> -->
        
        <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/vue/3.2.37/vue.global.min.js"></script> -->
        <!-- <script src="https://unpkg.com/vue@3"></script> -->
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <!-- <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script> -->

        <!-- <script src="https://cdn.jsdelivr.net/npm/vue/dist/vue.js"></script> -->
        

        <!-- <script src="https://unpkg.com/vue@latest"></script> -->

        <script src="https://cdnjs.cloudflare.com/ajax/libs/vue/2.5.17/vue.js"></script>

        <!-- <script src="https://unpkg.com/vue-multiselect@2.1.6"></script>
        <link rel="stylesheet" href="https://unpkg.com/vue-multiselect@2.1.6/dist/vue-multiselect.min.css"> -->
        <!-- <link rel="stylesheet" href="https://unpkg.com/vue-multiselect@2.1.0/dist/vue-multiselect.min.css"> -->

        <!-- <script src="https://unpkg.com/vue-select@beta"></script>
        <link rel="stylesheet" href="https://unpkg.com/vue-select/dist/vue-select.css"> -->

        <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/vue-multiselect/3.0.0-alpha.1/vue-multiselect.min.js"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/vue-multiselect/3.0.0-alpha.1/vue-multiselect.min.css"> -->

        <!-- <script src="https://unpkg.com/vue-multiselect@2.1.0"></script>
        <link rel="stylesheet" href="https://unpkg.com/vue-multiselect@2.1.0/dist/vue-multiselect.min.css"> -->

        <!-- <script src="https://unpkg.com/vue-multiselect@2.1.0"></script>
        <link rel="stylesheet" href="https://unpkg.com/vue-multiselect@2.1.0/dist/vue-multiselect.min.css"> -->

        <script src="https://cdnjs.cloudflare.com/ajax/libs/vue-multiselect/3.0.0-alpha.2/vue-multiselect.min.js"></script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/vue-multiselect/3.0.0-alpha.2/dist/vue-multiselect.min.css" rel="stylesheet"/>

    </body>
</html>
