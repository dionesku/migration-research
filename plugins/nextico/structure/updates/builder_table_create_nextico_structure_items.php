<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoStructureItems extends Migration
{
    public function up()
    {
        Schema::create('nextico_structure_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('type');
            $table->integer('book_type')->nullable();
            $table->string('title')->nullable();
            $table->string('original_title')->nullable();
            $table->text('abstract')->nullable();
            $table->text('original_abstract')->nullable();
            $table->integer('journal_id')->nullable();
            $table->string('issue')->nullable();
            $table->string('volume')->nullable();
            $table->string('page_numbers')->nullable();
            $table->integer('publisher_id')->nullable();
            $table->integer('year')->nullable();
            $table->integer('end_year')->nullable();
            $table->text('authors_affilitations')->nullable();
            
            $table->string('doi')->nullable();
            $table->string('issn')->nullable();
            $table->string('isbn')->nullable();
            $table->string('lccn')->nullable();
            $table->string('oclc')->nullable();
            $table->text('url')->nullable();
            
            $table->integer('access_type')->nullable()->default(0);
            $table->integer('language')->nullable();
            $table->date('online_publication_date')->nullable();
            $table->text('table_of_contents')->nullable();
            $table->string('edition')->nullable();
            $table->integer('total_number_of_pages')->nullable();
            $table->string('location')->nullable();
            
            $table->integer('parent_entity')->nullable();
            $table->string('project_acronym')->nullable();
            $table->string('project_id')->nullable();
            $table->integer('funding_organisation_id')->nullable();
            $table->string('dataset_id')->nullable();
            $table->integer('organisation_id')->nullable();
            $table->integer('frequency')->nullable();
            $table->integer('status')->nullable()->default(0);
            
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_structure_items');
    }
}