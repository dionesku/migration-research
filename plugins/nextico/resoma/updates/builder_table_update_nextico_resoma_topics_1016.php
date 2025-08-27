<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaTopics_1016 extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_topics', function($table)
        {
            $table->text('short_description');
            $table->text('external_link');
            $table->integer('taxonomy_id')->nullable()->unsigned();
            $table->text('twitter_thread');
            $table->text('twitter_embed');
            $table->text('search_query');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_topics', function($table)
        {
            $table->dropColumn('short_description');
            $table->dropColumn('external_link');
            $table->dropColumn('taxonomy_id');
            $table->dropColumn('twitter_thread');
            $table->dropColumn('twitter_embed');
            $table->dropColumn('search_query');
        });
    }
}