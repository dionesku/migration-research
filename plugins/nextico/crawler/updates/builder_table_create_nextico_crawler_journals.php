<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerJournals extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_journals', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title');
            $table->integer('rank')->nullable()->default(0);
            $table->string('issn')->nullable();
            $table->string('eissn')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_journals');
    }
}
