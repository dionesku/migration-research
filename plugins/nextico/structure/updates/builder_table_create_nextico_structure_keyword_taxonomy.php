<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureKeywordTaxonomy extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_keyword_taxonomy', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('keyword_id')->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->primary(['keyword_id', 'taxonomy_id'], 'keyword_taxonomy');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_keyword_taxonomy');
    }
}