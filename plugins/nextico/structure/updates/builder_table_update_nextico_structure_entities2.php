<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->string('city')->nullable()->after('url');
            $table->string('country')->nullable()->after('city');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('city');
            $table->dropColumn('country');
        });
    }
}