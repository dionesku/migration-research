<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerWosItems_042 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->string('original_type')->nullable();
            $table->longText('raw_xml')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->dropColumn('original_type');
            $table->dropColumn('raw_xml');
        });
    }
}