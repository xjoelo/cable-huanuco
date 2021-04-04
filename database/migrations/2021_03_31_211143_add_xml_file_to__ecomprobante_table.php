<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddXmlFileToEcomprobanteTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('EComprobante', function (Blueprint $table) {
            $table->string('xmlFile')->after('Cloud')->nullable();
            $table->string('cdrFile')->after('xmlFile')->nullable();
            $table->date('fechaEnvio')->after('cdrFile')->nullable();
            $table->string('xmlFileAnulado')->after('fechaEnvio')->nullable();
            $table->string('cdrFileAnulado')->after('xmlFileAnulado')->nullable();
            $table->date('fechaEnvioAnulado')->after('cdrFileAnulado')->nullable();
            $table->string('mensajeEnvioAnuladoSunat')->after('fechaEnvioAnulado')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('Ecomprobante', function (Blueprint $table) {
            //
        });
    }
}
