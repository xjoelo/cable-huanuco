<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotaCreditoDetallesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nota_credito_detalles', function (Blueprint $table) {
            $table->id();

            $table->integer('idNotaCredito')->nullable();
            $table->integer('idContenedor')->nullable();
            $table->string('nombreProducto')->nullable();
            $table->string('descripcionProducto')->nullable();
            $table->decimal('valorUnitario', 7, 2)->nullable();
            $table->decimal('cantidad',7,3)->nullable();
            $table->string('unidadMedida',10)->nullable();
            $table->decimal('importe')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('nota_credito_detalles');
    }
}
