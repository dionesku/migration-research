<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureVerificationItems_070 extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_verification_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type')->unsigned()->nullable();
            $table->string('title')->nullable();
            $table->string('doi')->nullable();
            $table->integer('year')->nullable();
            $table->text('url')->nullable();
            $table->string('volume')->nullable();
            $table->string('issue')->nullable();
            $table->string('pages')->nullable();
            $table->integer('item_id')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_verification_items');
    }
}