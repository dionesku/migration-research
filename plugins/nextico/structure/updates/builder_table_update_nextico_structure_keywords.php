<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureKeywords extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->integer('source_type')->nullable()->unsigned()->default(0);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->dropColumn('source_type');
        });
    }
}
