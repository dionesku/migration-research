<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureKeywords_064 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->unique('title', 'title_unique');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_keywords', function($table)
        {
            $table->dropUnique('title_unique');
        });
    }
}