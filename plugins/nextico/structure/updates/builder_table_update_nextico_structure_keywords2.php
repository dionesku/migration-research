<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureKeywords2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->string('created_ip')->nullable();
            $table->string('updated_ip')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->dropColumn('created_ip');
            $table->dropColumn('updated_ip');
        });
    }
}