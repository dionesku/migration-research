<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoResomaDiscussionUser_108 extends Migration
{
    public function up()
    {
        Schema::create('nextico_resoma_discussion_user', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('discussion_id')->unsigned();
            $table->integer('user_id')->unsigned();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_resoma_discussion_user');
    }
}