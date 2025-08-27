<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerDoiFilesItems_048 extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_doi_files_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('doi_file_id')->unsigned();
            $table->integer('item_id')->nullable()->unsigned();
            $table->string('doi');
            $table->datetime('created_at')->nullable();
            $table->integer('new_item')->nullable()->unsigned()->default(0);
            $table->primary(['doi_file_id', 'doi'], 'file_id_doi');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_doi_files_items');
    }
}