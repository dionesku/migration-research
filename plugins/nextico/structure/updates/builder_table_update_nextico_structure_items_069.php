<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems_069 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('deleted_at');
        });
    }
}