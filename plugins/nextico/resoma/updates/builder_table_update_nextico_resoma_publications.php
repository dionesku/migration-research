<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaPublications extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_publications', function($table)
        {
            $table->integer('topic_id')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_publications', function($table)
        {
            $table->dropColumn('topic_id');
        });
    }
}
