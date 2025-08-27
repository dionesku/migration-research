<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerApiSources3 extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->text('uri')->nullable()->unsigned(false)->default(null)->change();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_api_sources', function($table)
        {
            $table->string('uri', 191)->nullable()->unsigned(false)->default(null)->change();
        });
    }
}
