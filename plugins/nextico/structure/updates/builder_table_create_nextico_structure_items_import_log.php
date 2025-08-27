<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemsImportLog extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_items_import_log', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('item_id')->unsigned();
            $table->string('source')->nullable();
            $table->string('title')->nullable();
            $table->string('doi')->nullable();
            $table->string('wos_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            
            $table->index(['item_id'], 'item_id');
            $table->index(['doi'], 'doi');
            $table->index(['wos_id'], 'wos_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_items_import_log');
    }
}