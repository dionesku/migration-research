<?php namespace Nextico\Crawler\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateNexticoCrawlerDoiFiles_047 extends Migration
{
    public function up()
    {
        Schema::create('nextico_crawler_doi_files', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('front_user_id')->nullable()->unsigned();
            $table->integer('backend_user_id')->nullable()->unsigned();
            $table->text('export_path')->nullable();

            // 0: not started, 1: in progress, 2: completed successfully, 3: completed with errors 
            $table->integer('import_status')->nullable()->unsigned()->default(0); 

            $table->dateTime('imported_at')->nullable()->default(null);
            $table->integer('number_of_dois')->nullable()->unsigned();
            $table->integer('existing_items')->nullable()->unsigned()->default(0); // matching item already in db 
            $table->integer('new_items')->nullable()->unsigned()->default(0); // matching item was created on this import 
            $table->integer('dois_not_found')->nullable()->unsigned()->default(0); // dois we haven't found items for 
            $table->longText('import_log')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('nextico_crawler_doi_files');
    }
}