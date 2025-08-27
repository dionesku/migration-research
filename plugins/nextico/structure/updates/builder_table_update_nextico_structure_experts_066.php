<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts_066 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->mediumText('meta_data')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('meta_data');
        });
    }
}