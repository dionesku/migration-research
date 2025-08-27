<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureExpertTaxonomy_067 extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_expert_taxonomy', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('expert_id')->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->primary(['expert_id', 'taxonomy_id'], 'expert_taxonomy'); 
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_expert_taxonomy');
    }
}