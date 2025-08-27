<?php namespace Crossmigration\Blog\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateCrossmigrationBlogPost extends Migration
{
    public function up()
    {
        Schema::create('crossmigration_blog_post', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('title');
            $table->text('body')->nullable();
            $table->integer('category')->nullable()->unsigned()->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('crossmigration_blog_post');
    }
}
