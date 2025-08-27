<?php namespace Nextico\Resoma\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoResomaPublications2 extends Migration
{
    public function up()
    {
        Schema::table('nextico_resoma_publications', function($table)
        {
            $table->string('authors', 255);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_resoma_publications', function($table)
        {
            $table->dropColumn('authors');
        });
    }
}
