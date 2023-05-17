<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NotaCredito extends Model
{
	public $timestamps  = false; 
    protected $dateFormat = 'Y-m-d\TH:i:s';
	public function detalle()
    {
        return $this->hasMany('App\NotaCreditoDetalle','idNotaCredito');
    }
    public function pago()
    {
        return $this->belongsTo('App\Pago','idComprobanteAfectado');
    }
    protected $dates = [
        'fechaEmision',
        'fechaEnvio'
    ];
}
