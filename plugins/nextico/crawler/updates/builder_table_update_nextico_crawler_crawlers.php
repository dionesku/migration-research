<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerCrawlers extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->boolean('cron_active')->nullable()->default(0);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropColumn('cron_active');
        });
    }
}
