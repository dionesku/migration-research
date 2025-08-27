<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomyConfig2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomy_config', function($table)
        {
            $table->mediumText('advanced_search_query')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomy_config', function($table)
        {
            $table->dropColumn('advanced_search_query');
        });
    }
}