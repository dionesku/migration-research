<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureEntityTaxonomy extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_entity_taxonomy', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('entity_id')->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->primary(['entity_id', 'taxonomy_id'], 'entity_taxonomy');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_entity_taxonomy');
    }
}