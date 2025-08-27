<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureTaxonomies extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_taxonomies', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('parent_id')->unsigned()->default(0);
            $table->integer('root_id')->unsigned()->default(0);
            $table->integer('type')->unsigned()->default(1);
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('sort_order')->unsigned()->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_taxonomies');
    }
}