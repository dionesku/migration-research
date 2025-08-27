<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerCrawlers2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->integer('total_items')->nullable()->after('title')->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropColumn('total_items');
        });
    }
}