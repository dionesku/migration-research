<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItems extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->integer('access_type')->default(null)->change();
            $table->string('language', 10)->nullable()->unsigned(false)->default(null)->change();
            $table->integer('status')->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->integer('access_type')->default(0)->change();
            $table->integer('language')->nullable()->unsigned(false)->default(null)->change();
            $table->integer('status')->default(0)->change();
        });
    }
}
