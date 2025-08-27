<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1046 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->index('last_crawled_at', 'last_crawled_at');
        });
        
    }

    public function down()
    {
        Schema::table('nextico_crawler_crawlers', function($table)
        {
            $table->dropIndex('last_crawled_at');
        });
    }
}