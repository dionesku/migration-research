<?php namespace Crossmigration\Blog\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateCrossmigrationBlogPosts2 extends Migration
{
    public function up()
    {
        Schema::table('crossmigration_blog_posts', function($table)
        {
            $table->renameColumn('category', 'type');
        });
    }
    
    public function down()
    {
        Schema::table('crossmigration_blog_posts', function($table)
        {
            $table->renameColumn('type', 'category');
        });
    }
}
