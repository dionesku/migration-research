<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources8 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('list_parse_pattern', 191)->nullable()->default('')->change();
            $table->string('article_parse_pattern', 191)->nullable()->default('')->change();
            
            
            $table->string('article_title_parse_pattern')->nullable()->default('')->change();
            $table->string('article_abstract_parse_pattern')->nullable()->default('')->change();
            $table->string('article_author_parse_pattern')->nullable()->default('')->change();
            $table->string('article_publish_date_parse_pattern')->nullable()->default('')->change();
            
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->string('list_parse_pattern', 191)->nullable(false)->change();
            $table->string('article_parse_pattern', 191)->nullable(false)->change();
        });
    }
}