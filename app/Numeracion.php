<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Numeracion extends Model
{
	protected $table = 'Numeracion';
	
	protected $primaryKey = 'IdNumeracion';


	public $timestamps  = false; 
}
