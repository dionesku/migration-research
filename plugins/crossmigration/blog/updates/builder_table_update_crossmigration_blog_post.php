<?php namespace Crossmigration\Blog\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateCrossmigrationBlogPost extends Migration
{
    public function up()
    {
        Schema::table('crossmigration_blog_post', function($table)
        {
            $table->string('title')->change();
        });
    }
    
    public function down()
    {
        Schema::table('crossmigration_blog_post', function($table)
        {
            $table->string('title', 191)->change();
        });
    }
}
