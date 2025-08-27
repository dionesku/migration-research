<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts3 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->string('middle_name')->nullable()->after('first_name');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('middle_name');
        });
    }
}