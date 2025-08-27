<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomyConfig extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomy_config', function($table)
        {
            $table->boolean('config_live')->default(0);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomy_config', function($table)
        {
            $table->dropColumn('config_live');
        });
    }
}
