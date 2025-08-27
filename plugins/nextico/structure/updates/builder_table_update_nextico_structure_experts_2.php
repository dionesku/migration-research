<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->integer('imiscoe_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('imiscoe_id');
        });
    }
}
