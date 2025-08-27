<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerKeywordTaxonomy extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_keyword_taxonomy', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('keyword_id')->unsigned();
            $table->integer('taxonomy_id')->unsigned();
            $table->primary(['keyword_id', 'taxonomy_id']);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_keyword_taxonomy');
    }
}