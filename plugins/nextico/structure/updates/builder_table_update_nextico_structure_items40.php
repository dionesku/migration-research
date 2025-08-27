<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems40 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->text('subtitle')->nullable()->after('original_title');
            $table->text('original_subtitle')->nullable()->after('subtitle');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropColumn('subtitle');
            $table->dropColumn('original_subtitle');
        });
    }
}