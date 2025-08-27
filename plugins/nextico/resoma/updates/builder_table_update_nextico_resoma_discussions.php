<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaDiscussions extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_discussions', function($table)
        {
            $table->string('slug')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_discussions', function($table)
        {
            $table->dropColumn('slug');
        });
    }
}
