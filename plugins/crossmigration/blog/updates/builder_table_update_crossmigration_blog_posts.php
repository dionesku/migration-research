<?php namespace Crossmigration\Blog\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateCrossmigrationBlogPosts extends Migration
{
    public function up()
    {
        Schema::rename('crossmigration_blog_post', 'crossmigration_blog_posts');
    }
    
    public function down()
    {
        Schema::rename('crossmigration_blog_posts', 'crossmigration_blog_post');
    }
}
