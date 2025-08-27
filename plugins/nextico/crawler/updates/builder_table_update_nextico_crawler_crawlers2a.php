<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerCrawlers2a extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->text('last_crawled_params')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropColumn('last_crawled_params');
        });
    }
}
