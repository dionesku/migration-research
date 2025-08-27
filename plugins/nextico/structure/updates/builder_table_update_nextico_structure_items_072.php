<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems_072 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->integer('wos_citations_count')->nullable()->unsigned();
            $table->dateTime('wos_citations_last_updated')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('wos_citations_count');
            $table->dropColumn('wos_citations_last_updated');
        });
    }
}