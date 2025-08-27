<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoCrawlerTaxonomies extends Migration
{
    public function up()
    {
        Schema::table('nextico_crawler_taxonomies', function($table)
        {
            $table->boolean('allow_nodes')->default(1);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_crawler_taxonomies', function($table)
        {
            $table->dropColumn('allow_nodes');
        });
    }
}