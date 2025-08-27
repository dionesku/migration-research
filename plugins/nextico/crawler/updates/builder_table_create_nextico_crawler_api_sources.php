<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerApiSources extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_api_sources', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type')->nullable()->unsigned()->default(0);
            $table->integer('api_id')->unsigned();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('uri')->nullable();
            $table->text('params')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_api_sources');
    }
}