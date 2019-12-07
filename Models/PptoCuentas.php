<?php
	require('vendor/autoload.php');
	use Illuminate\Database\Eloquent\Model;

	class PptoCuentas extends Model{
		protected $table = 'pptocuentas';
		protected $primaryKey = 'cuenta';
		public $timestamps = false;
	}