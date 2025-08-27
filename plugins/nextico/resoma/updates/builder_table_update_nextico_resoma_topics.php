<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaTopics extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_topics', function($table)
        {
            $table->smallInteger('year')->nullable()->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_topics', function($table)
        {
            $table->dropColumn('year');
        });
    }
}
