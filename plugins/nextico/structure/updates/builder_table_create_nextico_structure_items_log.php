<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemsLog extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_items_log', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('item_id')->unsigned()->index('item_id');
            $table->integer('user_id')->nullable()->unsigned()->default(0);
            $table->integer('backend_user_id')->nullable()->unsigned()->default(0);
            $table->integer('type_id')->nullable()->unsigned()->default(0);
            $table->longText('item_data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            //$table->primary(['item_id']);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_items_log');
    }
}