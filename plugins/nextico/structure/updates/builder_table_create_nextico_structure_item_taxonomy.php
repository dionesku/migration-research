<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemTaxonomy extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_item_taxonomy', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('item_id')->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->primary(['item_id', 'taxonomy_id'], 'item_taxonomy');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_item_taxonomy');
    }
}