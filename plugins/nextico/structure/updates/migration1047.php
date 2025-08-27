<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1047 extends Migration
{
    public function up()
    {
        // add index on type column in nextico_structure_items
        Schema::table('nextico_structure_items', function($table)
        {
            $table->index('type', 'items_type');
        });
        
        // add index on item_id in nextico_structure_entity_item
        Schema::table('nextico_structure_entity_item', function($table)
        {
            $table->index('item_id', 'item_id_index');
        });
    }

    public function down()
    {
        Schema::table('nextico_structure_items', function($table)
        {
            $table->dropIndex('items_type');
        });
        
        Schema::table('nextico_structure_entity_item', function($table)
        {
            $table->dropIndex('item_id_index');
        });
    }
}