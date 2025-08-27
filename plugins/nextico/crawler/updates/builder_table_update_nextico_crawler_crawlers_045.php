<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerCrawlers_045 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dateTime('last_crawled_at')->nullable()->default(null);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropColumn('last_crawled_at');
        });
    }
}