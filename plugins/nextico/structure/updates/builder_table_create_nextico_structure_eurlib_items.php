<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureEurlibItems extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_eurlib_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('wos_id')->index('wos_id');
            $table->string('doi')->index('doi')->nullable();
            $table->longText('abstract')->nullable();
            $table->longText('meta_data')->nullable();
            $table->integer('citations_count')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_eurlib_items');
    }
}