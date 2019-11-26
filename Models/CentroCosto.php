<?php
	require('vendor/autoload.php');
	use Illuminate\Database\Eloquent\Model;
	
	class CentroCosto extends Model
	{
		protected $table = 'centrocosto';
		public $timestamps = false;
	}