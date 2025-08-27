<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureExpertKeyword extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_expert_keyword', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('expert_id')->unsigned();
            $table->integer('keyword_id')->unsigned();
            $table->primary(['expert_id', 'keyword_id'], 'expert_keyword');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_expert_keyword');
    }
}