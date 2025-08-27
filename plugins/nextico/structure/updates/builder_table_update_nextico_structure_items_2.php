<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems_2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->string('scopus_type')->nullable();
            $table->string('scopus_subtype')->nullable();
            $table->string('unpaywall_genre')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('scopus_type');
            $table->dropColumn('scopus_subtype');
            $table->dropColumn('unpaywall_genre');
        });
    }
}
