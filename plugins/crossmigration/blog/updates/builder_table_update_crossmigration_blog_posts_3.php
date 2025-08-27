<?php namespace Crossmigration\Blog\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateCrossmigrationBlogPosts3 extends Migration
{
    public function up()
    {
        Schema::table('crossmigration_blog_posts', function($table)
        {
            $table->string('slug', 255)->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('crossmigration_blog_posts', function($table)
        {
            $table->dropColumn('slug');
        });
    }
}
