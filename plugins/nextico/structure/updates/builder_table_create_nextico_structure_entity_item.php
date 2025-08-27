<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureEntityItem extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_entity_item', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('entity_id')->unsigned();
            $table->integer('item_id')->unsigned();
            $table->integer('entity_role')->unsigned();
            $table->primary(['entity_id', 'item_id'], 'entity_item'); 
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_entity_item');
    }
}