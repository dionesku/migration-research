<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerArticles extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_articles', function($table)
        {
            $table->string('original_url')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_articles', function($table)
        {
            $table->dropColumn('original_url');
        });
    }
}
