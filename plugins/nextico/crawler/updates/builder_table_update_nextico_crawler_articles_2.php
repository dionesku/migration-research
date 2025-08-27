<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerArticles2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_articles', function($table)
        {
            $table->integer('source_id')->default(0)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_articles', function($table)
        {
            $table->integer('source_id')->default(null)->change();
        });
    }
}
