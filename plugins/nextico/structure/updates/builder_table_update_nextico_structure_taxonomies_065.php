<?php namespace Nextico\Structure\Updates;

use DB;
use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureTaxonomies_065 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->integer('has_page')->nullable()->unsigned()->default(0);
        });
        $this->seedHasPageField();
    }
    
    public function down()
    {
        Schema::table('nextico_structure_taxonomies', function($table)
        {
            $table->dropColumn('has_page');
        });
    }

    /**
     * The field is set to 0 by default to all items  
     * We want to set it to 1 to all items are final children 
     */
    protected function seedHasPageField() 
    {
        DB::update('UPDATE nextico_structure_taxonomies AS parent 
                LEFT JOIN nextico_structure_taxonomies AS child ON parent.id = child.parent_id 
                SET parent.has_page = 1
                WHERE parent.parent_id IS NOT NULL AND child.id IS NULL'); 
    }
}