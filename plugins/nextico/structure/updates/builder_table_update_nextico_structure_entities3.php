<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities3 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->string('organisation_region')->nullable()->after('organisation_name');
            $table->string('organisation_scheme')->nullable()->after('organisation_region');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('organisation_region');
            $table->dropColumn('organisation_scheme');
        });
    }
}