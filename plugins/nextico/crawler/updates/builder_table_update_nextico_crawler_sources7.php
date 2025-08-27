<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources7 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('article_title_parse_pattern')->nullable();
            $table->string('article_abstract_parse_pattern')->nullable();
            $table->string('article_author_parse_pattern')->nullable();
            $table->string('article_publish_date_parse_pattern')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('article_title_parse_pattern');
            $table->dropColumn('article_abstract_parse_pattern');
            $table->dropColumn('article_author_parse_pattern');
            $table->dropColumn('article_publish_date_parse_pattern');
        });
    }
}