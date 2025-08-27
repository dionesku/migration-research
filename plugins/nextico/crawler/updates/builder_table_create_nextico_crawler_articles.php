<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerArticles extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_articles', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('doi_code')->nullable();
            $table->string('title')->nullable();
            $table->text('abstract_text')->nullable();
            $table->text('body_text')->nullable();
            $table->dateTime('publish_date')->nullable()->default(null);
            $table->integer('source_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_articles');
    }
}
