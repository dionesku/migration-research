<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->string('imiscoe_url')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('imiscoe_url');
        });
    }
}
