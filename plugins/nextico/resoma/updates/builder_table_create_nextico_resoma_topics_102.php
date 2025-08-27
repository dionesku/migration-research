<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoResomaTopics_102 extends Migration
{
    public function up()
    {
        Schema::create('nextico_resoma_topics', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('category_id')->unsigned();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->integer('discussion_id')->nullable();
            $table->boolean('status')->nullable()->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_resoma_topics');
    }
}