<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEurlibItems_062 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->string('parent_title', 255)->nullable();
            $table->integer('parent_item_id')->nullable()->unsigned();
            $table->string('publisher_name', 255)->nullable();
            $table->integer('publisher_entity_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->dropColumn('parent_title');
            $table->dropColumn('parent_item_id');
            $table->dropColumn('publisher_name');
            $table->dropColumn('publisher_entity_id');
        });
    }
}
