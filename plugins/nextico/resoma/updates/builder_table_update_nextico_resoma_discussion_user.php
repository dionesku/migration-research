<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaDiscussionUser extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_discussion_user', function($table)
        {
            $table->increments('id')->unsigned();
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_discussion_user', function($table)
        {
            $table->dropColumn('id');
        });
    }
}
