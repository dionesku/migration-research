<?php namespace Nextico\Structure\Updates;

use DB;
use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts_074 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->string('imiscoe_email')->nullable();
            $table->smallInteger('public')->nullable()->unsigned()->default(0);
        });

        // publish all profiles that currently have users associated, 
        // to emulate the functionality at the time of implementation 
        DB::table('nextico_structure_experts') 
            ->where('user_id', '>', 0)
            ->update([
                'public' => 1
            ]);

    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('imiscoe_email');
            $table->dropColumn('public');
        });
    }
}