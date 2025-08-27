<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerImporters_041 extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_importers', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title');
            $table->integer('items_type');
            $table->integer('total_items')->nullable();
            $table->text('mappings')->nullable();
            $table->text('params')->nullable();
            $table->boolean('cron_active')->nullable()->default(0);
            $table->text('last_crawled_params')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_importers');
    }
}