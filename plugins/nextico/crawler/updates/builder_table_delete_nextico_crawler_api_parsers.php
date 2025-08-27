<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableDeleteNexticoCrawlerApiParsers extends Migration
{
    public function up()
    {
        Schema::dropIfExists('nextico_crawler_api_parsers');
    }
    
    public function down()
    {
        Schema::create('nextico_crawler_api_parsers', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type')->unsigned()->default(0);
            $table->integer('api_id')->unsigned()->default(0);
            $table->string('title', 191)->nullable();
            $table->text('description')->nullable();
            $table->string('uri', 191)->nullable();
            $table->text('params')->nullable();
            $table->string('item_source_path', 191)->nullable();
            $table->text('item_mappings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
}
