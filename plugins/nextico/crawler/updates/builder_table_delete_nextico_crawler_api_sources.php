<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableDeleteNexticoCrawlerApiSources extends Migration
{
    public function up()
    {
        Schema::dropIfExists('nextico_crawler_api_sources');
    }
    
    public function down()
    {
        Schema::create('nextico_crawler_api_sources', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type')->nullable()->unsigned()->default(0);
            $table->integer('api_id')->unsigned();
            $table->string('title', 191)->nullable();
            $table->text('description')->nullable();
            $table->text('uri')->nullable();
            $table->text('params')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->text('item_mappings')->nullable();
            $table->string('item_source_path', 191)->nullable();
        });
    }
}
