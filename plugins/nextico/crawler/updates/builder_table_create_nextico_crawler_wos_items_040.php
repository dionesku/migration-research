<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerWosItems_040 extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_wos_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('wos_id')->unique('wos_id_unique');
            $table->string('doi')->nullable();
            $table->integer('type')->nullable()->default(0)->index('item_type');
            $table->text('crawler_ids')->nullable();
            $table->text('title');
            $table->mediumText('abstract')->nullable();
            $table->mediumText('meta_data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_wos_items');
    }
}