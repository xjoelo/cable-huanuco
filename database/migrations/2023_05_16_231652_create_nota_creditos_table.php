<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotaCreditosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nota_creditos', function (Blueprint $table) {
            $table->id();
            $table->string('nroComprobante')->unique();
            $table->string('serieComprobante')->nullable();
            $table->string('numeroComprobante')->nullable();

            $table->date('fechaEmision')->nullable();
            $table->string('tipoDocumentoCliente')->nullable();
            $table->string('nombreCliente')->nullable();
            $table->string('nroDocumentoCliente')->nullable();
            $table->text('direccionCliente')->nullable();
            $table->string('departamento')->nullable();
            $table->string('provincia')->nullable();
            $table->string('distrito')->nullable();
            
            $table->string('tipoComprobante')->nullable();
            $table->decimal('subTotalVentas',7,2)->nullable();
            $table->decimal('igvVentas',7,2)->nullable();
            $table->decimal('totalExonerada',7,2)->nullable();
            $table->decimal('totalGravada',7,2)->nullable();
            $table->decimal('totalVentas',7,2)->nullable();
            $table->string('letras')->nullable();

            $table->bigInteger('idComprobanteAfectado')->nullable();
            $table->string('tipoComprobanteAfectado',2)->nullable();
            $table->string('nroComprobanteAfectado',50)->nullable();

            $table->boolean('enviadoSunat')->default(0);
            $table->dateTime('fechaEnvio')->nullable();
            $table->text('mensajeEnvioSunat')->nullable();

            $table->string('resumenHash')->nullable();

            $table->text('xmlFile')->nullable();
            $table->text('cdrFile')->nullable();
            $table->integer('idUser')->nullable();// LIOSTO
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('nota_creditos');
    }
}
