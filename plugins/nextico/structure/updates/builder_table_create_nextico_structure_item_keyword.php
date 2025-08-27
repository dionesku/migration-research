<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemKeyword extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_item_keyword', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('item_id')->unsigned();
            $table->integer('keyword_id')->unsigned();
            $table->primary(['item_id', 'keyword_id'], 'item_keyword');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_item_keyword');
    }
}