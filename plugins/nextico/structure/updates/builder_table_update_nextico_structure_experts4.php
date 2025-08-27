<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts4 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->text('url')->nullable()->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->string('url', 191)->nullable()->unsigned(false)->default(null)->change();
        });
    }
}
