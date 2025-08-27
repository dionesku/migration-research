<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources_2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('article_doi_parse_pattern')->nullable();
            $table->string('list_parse_pattern', 191)->default(null)->change();
            $table->string('article_parse_pattern', 191)->default(null)->change();
            $table->string('article_title_parse_pattern', 191)->default(null)->change();
            $table->string('article_abstract_parse_pattern', 191)->default(null)->change();
            $table->string('article_author_parse_pattern', 191)->default(null)->change();
            $table->string('article_publish_date_parse_pattern', 191)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('article_doi_parse_pattern');
            $table->string('list_parse_pattern', 191)->default(null)->change();
            $table->string('article_parse_pattern', 191)->default(null)->change();
            $table->string('article_title_parse_pattern', 191)->default(null)->change();
            $table->string('article_abstract_parse_pattern', 191)->default(null)->change();
            $table->string('article_author_parse_pattern', 191)->default(null)->change();
            $table->string('article_publish_date_parse_pattern', 191)->default(null)->change();
        });
    }
}
