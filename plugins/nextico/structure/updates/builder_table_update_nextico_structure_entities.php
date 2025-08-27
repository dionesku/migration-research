<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->integer('qualification')->nullable()->unsigned()->after('type');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('qualification');
        });
    }
}