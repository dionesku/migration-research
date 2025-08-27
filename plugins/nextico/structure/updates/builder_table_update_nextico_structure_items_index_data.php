<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureItemsIndexData extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items_index_data', function($table)
        {
            $table->string('doi_api_item_original_url_domain', 255)->nullable()->after('doi_api_item_original_url');
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_items_index_data', function($table)
        {
            $table->dropColumn('doi_api_item_original_url_domain');
        });
    }
}