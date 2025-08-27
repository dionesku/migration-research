<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerCrawlers_2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->integer('rank')->nullable()->unsigned()->default(0);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropColumn('rank');
        });
    }
}
