<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureExperts extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_experts', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('current_employer')->nullable();
            $table->string('function')->nullable();
            $table->string('discipline')->nullable();
            $table->text('biography')->nullable();
            $table->text('projects')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_experts');
    }
}
