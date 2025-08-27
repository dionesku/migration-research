<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerWosItems_043 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->text('publisher_name')->nullable();
            $table->text('parent_title')->nullable();
            $table->string('title', 255)->nullable()->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->dropColumn('publisher_name');
            $table->dropColumn('parent_title');
        });
    }
}