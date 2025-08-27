<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerApiSources2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->string('item_source_path')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->dropColumn('item_source_path');
        });
    }
}
