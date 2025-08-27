<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources9 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->integer('child_list_crawler_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('child_list_crawler_id');
        });
    }
}