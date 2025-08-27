<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerSources3 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->integer('start_page_id')->nullable()->unsigned()->default(1)->after('list_url');
            $table->integer('end_page_id')->nullable()->unsigned()->after('start_page_id');
            $table->dateTime('last_parsed')->nullable()->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_sources', function($table)
        {
            $table->dropColumn('start_page_id');
            $table->dropColumn('end_page_id');
            $table->dateTime('last_parsed')->nullable(false)->change();
        });
    }
}