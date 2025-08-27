<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities_063 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->integer('wos_entity_id')->unique('wos_entity_id_unique')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('wos_entity_id');
        });
    }
}