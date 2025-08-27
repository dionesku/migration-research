<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerTempImportNodes extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_temp_import_nodes', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title')->nullable();
            $table->text('abstract')->nullable();
            $table->string('author_keywords')->nullable();
            $table->string('index_keywords')->nullable();
            $table->string('doi_code')->nullable();
            $table->string('source_title')->nullable();
            $table->string('document_type')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_temp_import_nodes');
    }
}
