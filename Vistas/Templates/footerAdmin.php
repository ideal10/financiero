
    </div>
    </div>
    </div>
    <footer>
        <script src="<?=media()."/plugins/jquery/jquery.min.js"?>"></script>
        <script src="<?=URL?>/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
        <script src="<?=URL?>/node_modules/axios/dist/axios.min.js"></script>

        <?php if(!empty($data['vue']) && $data['vue']==1){?>
                <script src="<?=URL?>/node_modules/vue3/dist/vue.global.js"></script>
                <?php if(!empty($data['stylebook'])){ ?><script src="<?=URL?>/node_modules/@ideal10/stylebook/dist/stylebook.global.js?v=<?= App\Html::assetVersion(BASE_URL.'/node_modules/@ideal10/stylebook/dist/stylebook.global.js') ?>"></script><?php } ?>

        <?php } else{?>
                <script src="<?=URL?>/node_modules/vue/dist/vue.min.js"></script>
        <?php } ?>
        
		
        <script src="<?=media()."/js/funciones_generales.js?v=".App\Html::assetVersion(BASE_URL."/assets/js/funciones_generales.js")?>"></script>

        <?php /* The shared date picker (css/calendario.js), which the date fields inside #myapp open. */ ?>
        <script src="<?=URL?>/css/calendario.js?v=<?= App\Html::assetVersion(BASE_URL.'/css/calendario.js') ?>"></script>
        <?php if(!empty($data['js'])) {?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".App\Html::assetVersion(BASE_URL."/assets/js/".$data['js'])?>"></script>
        <?php }?>
        <script src="<?=media()."/plugins/multiselect-vue/vue-multiselect.umd.min.js"?>"></script>
    </footer>
	</body>
</html>
