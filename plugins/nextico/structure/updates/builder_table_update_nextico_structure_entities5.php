<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEntities5 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->string('created_ip')->nullable();
            $table->string('updated_ip')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_entities', function($table)
        {
            $table->dropColumn('created_ip');
            $table->dropColumn('updated_ip');
        });
    }
}