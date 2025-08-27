<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemUser_071 extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_item_user', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('item_id')->unsigned();
            $table->integer('user_id')->unsigned();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->primary(['item_id', 'user_id'], 'item_user'); 
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_item_user');
    }
}