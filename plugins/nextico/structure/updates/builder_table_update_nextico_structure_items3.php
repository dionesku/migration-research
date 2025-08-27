<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems3 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->string('scopus_id')->nullable();
            $table->longText('imported_data')->nullable();
            $table->string('scopus_type')->change();
            $table->string('scopus_subtype')->change();
            $table->string('unpaywall_genre')->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('scopus_id');
            $table->dropColumn('imported_data');
            $table->string('scopus_type', 191)->change();
            $table->string('scopus_subtype', 191)->change();
            $table->string('unpaywall_genre', 191)->change();
        });
    }
}