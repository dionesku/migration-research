<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoResomaVideos_104 extends Migration
{
    public function up()
    {
        Schema::create('nextico_resoma_videos', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('video_url');
            $table->boolean('status')->nullable()->default(1);
            $table->integer('sort_order')->nullable()->unsigned()->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_resoma_videos');
    }
}