<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities2a extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->string('source_entity_id')->index('source_entity_id')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('source_entity_id');
        });
    }
}