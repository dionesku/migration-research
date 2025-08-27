<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerWosItems extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->text('raw_json')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_wos_items', function($table)
        {
            $table->dropColumn('raw_json');
        });
    }
}
