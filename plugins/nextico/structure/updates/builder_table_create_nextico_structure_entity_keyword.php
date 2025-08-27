<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureEntityKeyword extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_entity_keyword', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('entity_id')->unsigned();
            $table->integer('keyword_id')->unsigned();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_entity_keyword');
    }
}
