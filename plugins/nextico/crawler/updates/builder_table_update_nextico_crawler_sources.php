<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('list_parse_pattern')->after('url');
            $table->string('article_parse_pattern')->after('list_parse_pattern');
            $table->dateTime('last_parsed')->after('article_parse_pattern');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('list_parse_pattern');
            $table->dropColumn('article_parse_pattern');
            $table->dropColumn('last_parsed');
        });
    }
}