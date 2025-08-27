<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerKeywords extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_keywords', function($table)
        {
            $table->string('title')->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_keywords', function($table)
        {
            $table->string('title', 191)->change();
        });
    }
}
