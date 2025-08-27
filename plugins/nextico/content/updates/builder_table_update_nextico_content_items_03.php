<?php namespace Nextico\Content\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoContentItems_03 extends Migration
{
    public function up()
    {
        Schema::table('nextico_content_items', function($table)
        {
            $table->string('authors')->nullable()->after('title');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_content_items', function($table)
        {
            $table->dropColumn('authors');
        });
    }
}