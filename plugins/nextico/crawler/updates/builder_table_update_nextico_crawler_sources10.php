<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources10 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->renameColumn('list_parse_pattern', 'list_crawl_pattern');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->renameColumn('list_crawl_pattern', 'list_parse_pattern');
        });
    }
}