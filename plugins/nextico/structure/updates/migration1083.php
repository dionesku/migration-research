<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1083 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items_log', function($table)
        {
            $table->index('user_id', 'user_id');
        });
    }

    public function down()
    {
        Schema::table('nextico_structure_items_log', function ($table)
        {
            $table->dropIndex('user_id');
        });
    }
}