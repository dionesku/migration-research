<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerCrawlers extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_crawlers', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('type', 255);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->text('params')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_crawlers');
    }
}