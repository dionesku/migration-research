<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerWosItems_044 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->text('title')->nullable()->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->string('title', 255)->nullable()->unsigned(false)->default(null)->change();
        });
    }
}