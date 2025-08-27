<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItemsIndexData extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_items_index_data', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('item_doi')->nullable()->unique('doi_index');
            $table->mediumText('doi_api_data')->nullable();
            $table->mediumText('doi_api_item_original_url')->nullable();
            $table->mediumText('item_original_url')->nullable();
            $table->mediumText('html_raw')->nullable();
            $table->mediumText('html_clean')->nullable();
            $table->mediumText('text_raw')->nullable();
            $table->mediumText('text_clean')->nullable();
            $table->mediumText('extracted_data')->nullable();
            $table->mediumText('extracted_abstract')->nullable();
            $table->dateTime('doi_api_crawled_at')->nullable();
            $table->dateTime('item_url_crawled_at')->nullable();
            $table->dateTime('crawled_at')->nullable();
            $table->dateTime('parsed_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_items_index_data');
    }
}