<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomies_085 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->integer('category')->nullable()->unsigned()->default(1);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->dropColumn('category');
        });
    }
}