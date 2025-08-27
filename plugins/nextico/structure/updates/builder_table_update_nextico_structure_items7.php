<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems7 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->string('eissn')->nullable()->after('issn');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('eissn');
        });
    }
}