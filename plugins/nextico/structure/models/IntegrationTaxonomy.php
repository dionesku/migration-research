<?php namespace Nextico\Structure\Models;

use Nextico\Structure\Models\TaxonomyBase;
use Cms\Classes\Page;
use Config;

/**
 * Model
 */
class IntegrationTaxonomy extends TaxonomyBase
{

    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sortable;

    /**
     * The taxonomy category 
     * 1 for default Migration Research, 2 for Integration Practices
     * 
     * @var type 
     */
    public $category = 2;

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required',
    ];

    /**
     * Build the array of options for the parent dropdown 
     * 
     * @return type
     */
    public function getParentIdOptions() 
    {
        if($this->id) 
        {
            $data = TaxonomyBase::where('id', '<>', $this->id)
                    ->where('category', $this->category)
                    ->listsNested('title', 'id', '&nbsp;&nbsp;&nbsp;&nbsp;');
        }
        else 
        {
            $data = TaxonomyBase::where('category', $this->category)->listsNested('title', 'id', '&nbsp;&nbsp;&nbsp;&nbsp;');
        }

        return $data;
    }

    public function afterFetch()
    {
        // $this->taxonomy_url = url('/taxonomies', ['id' => $this->id]);
        // $this->taxonomy_url = url('/taxonomies', ['id' => $this->slug]);

        // takes care of url language/localisation automatically
        $this->taxonomy_url = Page::url('integration-taxonomy', ['taxonomy_id' => $this->slug]);
    }

    /**
     * Get the current taxonomy topic parents
     *
     * @param bool $includeType if we want to include the current branch top level (type)
     * @return array array of parrents of the current taxonomy topic
     *
     */
    public function getParentsTreeAttribute()
    {
        $parent = $parents[] = self::find($this->parent_id);
        while($parent !== null)
        {
            $parent = $parents[] = self::find($parent->parent_id);
        }

        // remove the last element (null)
        array_pop($parents);

        // add the type as the top level of the tryy
        // $type = Config::get('nextico.structure::taxonomy_types.' . $this->type);
        // $type['title'] = $type['name'];
        // $parents[] = $type;

        $parents = array_reverse($parents);

        return $parents;
    }

}
