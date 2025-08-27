<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources7 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->integer('items_type_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('items_type_id');
        });
    }
}
