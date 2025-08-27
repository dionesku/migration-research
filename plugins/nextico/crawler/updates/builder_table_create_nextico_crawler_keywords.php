<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerKeywords extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_keywords', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_keywords');
    }
}
