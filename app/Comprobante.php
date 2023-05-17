<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Comprobante extends Model
{
	protected $table = 'Ecomprobante';
	
	protected $primaryKey = 'IdComprobante';

	public $timestamps = false;

	protected $dateFormat = 'Y-m-d\TH:i:s';

	protected $dates = ['FechaEmision'];
	
	public function notacredito()
    {
        return $this->hasOne('App\NotaCredito','idComprobanteAfectado');
    }
	

}
