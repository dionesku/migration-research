<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems_061 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->string('wos_id', 30)->nullable()->unique('wos_id_unique');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('wos_id');
        });
    }
}