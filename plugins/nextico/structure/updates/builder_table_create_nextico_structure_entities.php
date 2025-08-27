<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureEntities extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_entities', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type')->unsigned()->default(1);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('organisation_name')->nullable();
            $table->text('url')->nullable();
            $table->string('job_title')->nullable();
            $table->text('institutional_affiliations')->nullable();
            $table->text('observation')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_entities');
    }
}