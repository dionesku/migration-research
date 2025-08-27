<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1021 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->index('doi', 'items_doi_unique');
        });
        
    }

    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropIndex('items_doi_unique');
        });
    }
}