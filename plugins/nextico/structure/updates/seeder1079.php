<?php namespace Nextico\Structure\Updates;

use Seeder;
use Nextico\Structure\Models\Taxonomy;

class Seeder1079 extends Seeder
{
    public function run()
    {
        $taxonomies = Taxonomy::all();
        foreach($taxonomies as $taxonomy) {
            $taxonomy->setSlugAttribute($taxonomy->slug);
            $taxonomy->update();
        }
    }
}