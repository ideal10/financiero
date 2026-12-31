<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
?>
<!DOCTYPE HTML>
    <html>
        <head>
            <title>Timeline</title>
            <script src="node_modules/vue/dist/vue.js"></script>
            <script src="node_modules/vue-multiselect/dist/vue-multiselect.min.js"></script>
            <link rel="stylesheet" href="node_modules/vue-multiselect/dist/vue-multiselect.min.css">
            
        </head>

        <body>
            <div id="app">

                <div>
                    <multiselect
                    v-model="value"
                    placeholder="city name?"
                    label="country" track-by="country"
                    :options="options"
                    :multiple="true"
                    :taggable="false"
                    ></multiselect>
                </div>

                <pre class="language-json"><code>{{ value  }}</code></pre>

            </div>

            <script type="module" src="./multiselect.js"></script>
        </body>
    </html>