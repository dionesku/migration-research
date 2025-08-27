<?php

namespace Nextico\Structure\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class Migration1082 extends Migration
{
    public function up()
    {
        Schema::table('nextico_structure_items', function ($table) {
            $table->index('wos_id', 'wos_id');
        });
    }

    public function down()
    {
        Schema::table('nextico_structure_items', function ($table) {
            $table->dropIndex('wos_id');
        });
    }
}