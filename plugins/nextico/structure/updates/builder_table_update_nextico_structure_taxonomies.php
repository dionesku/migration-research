<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomies extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->string('taxonomy_code')->unique()->nullable()->after('id');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->dropColumn('taxonomy_code');
        });
    }
}