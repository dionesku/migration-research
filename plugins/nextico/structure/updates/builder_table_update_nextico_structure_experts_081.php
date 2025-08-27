<?php namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateNexticoStructureExperts_081 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->smallInteger('accept_email_contact')->nullable()->unsigned()->default(1);
            $table->smallInteger('accept_feature_on_other_platforms')->nullable()->unsigned()->default(1);
        });
    }
    
    public function down()
    {
        Schema::table('nextico_structure_experts', function($table)
        {
            $table->dropColumn('accept_email_contact');
            $table->dropColumn('accept_feature_on_other_platforms');
        });
    }
}