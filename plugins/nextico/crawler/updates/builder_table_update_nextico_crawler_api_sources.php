<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerApiSources extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->text('item_mappings')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->dropColumn('item_mappings');
        });
    }
}
