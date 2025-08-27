<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomies_078 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->text('slug')->nullable()->after('title');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->dropColumn('slug');
        });
    }
}