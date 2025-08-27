<?php namespace Nextico\Structure\Models;

use Nextico\Structure\Models\TaxonomyBase;

/**
 * Model
 */
class Taxonomy extends TaxonomyBase
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sortable;

    /**
     * The taxonomy category 
     * 1 for default Migration Research, 2 for Integration Practices
     * 
     * @var type 
     */
    public $category = 1;
}
