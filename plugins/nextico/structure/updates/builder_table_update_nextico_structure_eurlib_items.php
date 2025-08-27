<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureEurlibItems extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->string('wos_id', 191)->unique('wos_id_unique')->change();
            $table->longText('raw_xml')->nullable();
            $table->longText('raw_json')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_eurlib_items', function($table)
        {
            $table->dropUnique('wos_id_unique');
            $table->dropColumn('raw_xml');
            $table->dropColumn('raw_json');
        });
    }
}