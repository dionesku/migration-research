<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureTaxonomyConfig extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_taxonomy_config', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('user_id')->nullable()->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->string('hash')->nullable();
            $table->text('config_data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_taxonomy_config');
    }
}
