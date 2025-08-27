<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('list_parse_pattern')->change();
            $table->string('article_parse_pattern')->change();
            $table->renameColumn('url', 'list_url');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('list_parse_pattern', 191)->change();
            $table->string('article_parse_pattern', 191)->change();
            $table->renameColumn('list_url', 'url');
        });
    }
}