<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEurlibItems2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->string('original_doctype')->nullable();
            $table->integer('cm_doctype')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->dropColumn('original_doctype');
            $table->dropColumn('cm_doctype');
        });
    }
}
