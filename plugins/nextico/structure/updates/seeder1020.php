<?php namespace Nextico\Structure\Updates;

use Seeder;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;

class Seeder1020 extends Seeder
{
    public function run()
    {

        // iterate through taxonomies and assign the corresponding code
        TaxonomyModel::seedTaxonomyCodes();

    }
    
    
}