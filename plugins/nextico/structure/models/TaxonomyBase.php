<?php namespace Nextico\Structure\Models;

use Cms\Classes\Page;
use Config;
use Illuminate\Support\Facades\DB;
use October\Rain\Database\Collection;
use Model;

/**
 * Model
 */
class TaxonomyBase extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sortable;
    use \October\Rain\Database\Traits\SimpleTree;

    public $implement = [
        'RainLab.Translate.Behaviors.TranslatableModel',
    ];

    public $translatable = [
        'title', 
        'description',
    ];

    /**
     * @var array Mass fillable fields
     */
    protected $fillable = [
        'type',
        'title', 
        'keywords', 
        'parent_id',
        'taxonomy_code',
        'category', 
    ];
    
    /**
     * @var array Guarded fields
     */
    protected $guarded = ['*'];

    /**
     * @var array Validation rules
     */
    public $rules = [
        'type' => 'required',
        'title' => 'required',
    ];
    
    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_structure_taxonomies';
    
    /**
     * Many to many relations 
     * 
     * @var array Relations
     */
    public $belongsToMany = [
        'keywords' => [
            'Nextico\Structure\Models\Keyword', 
            'table' => 'nextico_structure_keyword_taxonomy', 
            'key' => 'keyword_id',
            'otherKey' => 'taxonomy_id',
        ], 
        'items' => [
            'Nextico\Structure\Models\ItemBase', 
            'table' => 'nextico_structure_item_taxonomy', 
            'key'      => 'taxonomy_id',
            'otherKey' => 'item_id',
        ],
    ];
    
    /**
     * One to many relations 
     * 
     * @var array Relations
     */
    public $hasMany = [
        'configs' => [
            'Nextico\Structure\Models\TaxonomyConfig', 
        ],
    ];

    /**
     * Constructor to initialise all taxonomies with the correct category and other attributes
     */
    public function __construct(array $attributes = [])
    {

        // assign the category of the current taxonomy, depending on which model we instantiate 
        $attributes['category'] = $this->category;

        parent::__construct($attributes);

    }

    /**
     * Implement default filter for each taxonomy category so we only list the corresponding taxonomies/models
     * on their dedicated pages
     * @param category $excludeDeleted
     * @return category
     */
    public function newQuery($excludeDeleted = true)
    {
        if ($this->category) 
        {
            return parent::newQuery($excludeDeleted)
                ->where($this->table . '.category', '=', $this->category);
        }

        return parent::newQuery($excludeDeleted);
    }
    
    /**
     * Get the options for the type dropdown 
     * 
     * @return array id => name 
     */
    public function getTypeOptions() {
        
        $options = new Collection(Config::get('nextico.structure::taxonomy_types'));
        $options = $options->pluck('name', 'id')->toArray();
        return $options;
        
    }
    
    /**
     * Build the array of options for the parent dropdown 
     * 
     * @return type
     */
    public function getParentIdOptions() {
        
        $type = $this->type 
                ? $this->type 
                : key($this->getTypeOptions());
        
        if($this->id) {
            $data = TaxonomyBase::where('type', $type)
                    ->where('id', '<>', $this->id)
                    ->where('category', $this->category)
                    ->listsNested('title', 'id', '&nbsp;&nbsp;&nbsp;&nbsp;');
        }
        else {
            $data = TaxonomyBase::where('type', $type)->listsNested('title', 'id', '&nbsp;&nbsp;&nbsp;&nbsp;');
        }

        return $data;
    }

    /**
     * Generate taxonomy slug based on the parent tree
     */
    public function generateSlug() 
    {
        $tree = collect($this->parentsTree)->pluck('title')->toArray();
        $tree[] = $this->title;

        $tree_tmp = [];
        foreach ($tree as $k => $v) 
        {
            if (is_null($v))
            {
                continue;
            }

            $tree_tmp[] = str_slug($v); 
        }

        $tree = $tree_tmp;

        // this doesn't work as we have 2 taxonomies with exactly the same title, 
        // which would generate the same slug "disciplines" 
        // $tree = array_unique($tree);

        $slug = implode('-', $tree);

        return $slug;
    }

    /**
     * Set the Slug in the correct format 
     *
     * @param  string  $value
     * @return string
     */
    public function setSlugAttribute($value)
    {
        if(empty($value)) {
            $this->attributes['slug'] = $this->generateSlug();
        }
        else {
            $this->attributes['slug'] = $value;
        }
    }

    public function afterFetch() 
    {
        // $this->taxonomy_url = url('/taxonomies', ['id' => $this->id]);
        // $this->taxonomy_url = url('/taxonomies', ['id' => $this->slug]);
        
        // takes care of url language/localisation automatically 
        $this->taxonomy_url = Page::url('taxonomy', ['taxonomy_id' => $this->slug]);
    }

    /**
     * Set the correct default parent_id value in case one is missing 
     */
    public function beforeSave() {
        if(empty($this->parent_id)) {
            $this->parent_id = 0;
        }
        unset($this->taxonomy_url);
        $this->setSlugAttribute($this->slug);
    }
    
    public function getRootId() {
        
        if($this->parent_id == 0) {
            return $this->id;
        }
        else {
            $parent = $this->find($this->parent_id);
            return $parent->getRootId();
        }
        
    }
    
    /**
     * Returns a list of all root nodes, without eager loading.
     * @return \October\Rain\Database\Collection
     */
    public function scopeGetAllRoot($query)
    {
        return $query->where($this->getParentColumnName(), 0);
    }

    public static function getTaxonomyWithNestedChildren($item, $orderBy = null, $orderDirection = 'asc') 
    {
        $query = self::select(Db::raw('id, taxonomy_code, parent_id, root_id, type, title, description, REPLACE(REPLACE(title, "(", ""), ")", "") as title_stripped'))
                    ->where('parent_id', $item['id']);

        if($orderBy) {
            $query->orderBy($orderBy, $orderDirection);
        }
        $item['children'] = $query->get()->toArray();
        if(!isset($item['title_stripped'])) {
            $item['title_stripped'] = $item['title'];
        }
        
        foreach($item['children'] as $k => $child) {
            $item['children'][$k] = self::getTaxonomyWithNestedChildren($child, $orderBy, $orderDirection);
        }
        return $item;
    }
    
    /**
     * Filter results by either parentId, type or both
     * 
     * @param object $query query builder instance
     * @param integer $parentId parent id 
     * @param integer $typeId type id
     */
    public function scopeChildrenFlat($query, $parentId = null, $typeId = null, $joinTitles = null) {

        if($parentId !== null) {
             $query->where($this->table . '.parent_id', $parentId);
        }
        if($typeId !== null) {
             $query->where($this->table . '.type', $typeId);
        }
        
        $rawSelect = $this->table . '.title AS parent_title, ' . $this->table . '.id AS parent_id, children_tax.id, children_tax.title';
        if($joinTitles !== null) {
            $rawSelect .= ', CONCAT_WS("' . $joinTitles . '", ' . $this->table . '.title, children_tax.title) AS concat_title';
        }
        
        $query->select(Db::raw($rawSelect));
        
        
        
        $query->join($this->table . ' AS children_tax', $this->table . '.id', '=', 'children_tax.parent_id')
                ->orderBy($this->table . '.sort_order', 'asc')
                ->orderBy('children_tax.sort_order', 'asc');

    }

    /**
     * Non chaining scope, returns an eager loaded hierarchy tree. Children are
     * eager loaded inside the $model->children relation.
     * 
     * CrossMigration override of the NestedTree (parent class version) to allow sorting and preprocessing of the selected data 
     * 
     * @return Collection A collection
     */
    public function scopeGetNested($query, $orderBy = null, $orderDirection = 'asc')
    {
        // remove parenthesis to allow sorting by "title_stripped" 
        $query->select(Db::raw('*, REPLACE(REPLACE(title, "(", ""), ")", "") as title_stripped'));
        
        if($orderBy) {
            $query = $query->orderBy($orderBy, $orderDirection);
        }



        return $query->get()->toNested();
    }
    
    public static function getTaxonomyOptions($parentId = null, $typeId = null) {
        
        $options = self::childrenFlat($parentId, $typeId, ' >> ')->get()->pluck('concat_title', 'id');
        
        return $options;
        
    }
    
    /**
     * Method to return the config for the taxonomy tabs and dropdowns 
     * to be used by different controllers and models
     */
    public static function getTaxonomyTabFields() {
        
        $tabFields = [];
        
        $rootTaxonomies = self::getRootTaxonomies();
        
        foreach($rootTaxonomies as $taxonomyId => $taxonomy) {
            
            $tabFields['tax[' . $taxonomyId . ']'] = [
                'tab' => $taxonomy->title,
                'type' => 'repeater',
                'span' => 'full',
                'form' => [
                    'fields' => [
                        'tax' => [
                            'type' => 'dropdown',
                            'span' => 'full',
                            'options' => self::getTaxonomyOptions($taxonomyId, null), 
                        ]
                    ]
                ]
            ];
            
        }
        
        return $tabFields;
        
    }

    public static function getRootTaxonomies($typeId = null) {
        
        $types = new Collection(Config::get('nextico.structure::taxonomy_types'));
        
        if($typeId && $types->has($typeId)) {
            return self::getAllRoot()->where('type', $typeId)->get()->keyBy('id');
        }
        return self::getAllRoot()->get()->keyBy('id');
    }

    public static function getTaxonomyTree($byType = true) 
    {
        $allTaxonomies = self::getNested();

        if(!$byType) {
            return $allTaxonomies;
        }

        $types = new Collection(Config::get('nextico.structure::taxonomy_types'));
        $typesTree = [];

        foreach($types as $typeId => $type) {
            
            $typesTree[$typeId] = $allTaxonomies->filter(function($item) use($typeId) {
                return $item->type == $typeId; 
            });    
        }
        return $typesTree;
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
        while($parent !== null) {
            $parent = $parents[] = self::find($parent->parent_id);
        }

        // remove the last element (null)
        array_pop($parents);

        // add the type as the top level of the tryy 
        $type = Config::get('nextico.structure::taxonomy_types.' . $this->type);
        $type['title'] = $type['name'];
        $parents[] = $type;

        $parents = array_reverse($parents);

        return $parents;
    }

    /**
     * @param bool $simplified if true, each item will only return the id, title, url and children 
     */
    public static function highlightActiveTaxonomyTreeIds($ids = [], $onlyActive = true, $simplified = false) 
    {
        $tree = self::getTaxonomyTree(true); 
        $processedTree = [];
        foreach($tree as $k => $v) {
            $subTypeTree = $v->toArray();
            foreach($subTypeTree as $kk => $vv) {
                self::highlightActiveTaxonomySubTreeIds($subTypeTree[$kk], $ids, $onlyActive, $simplified);
                if(empty($subTypeTree[$kk])) {
                    unset($subTypeTree[$kk]);
                }
            }   
            $processedTree[$k] = $subTypeTree;
        } 
        return $processedTree;
    }

    public static function highlightActiveTaxonomySubTreeIds(&$v = [], $ids = [], $onlyActive = true, $simplified = false) 
    {
        // if the item is in the list of ids and it's the last leav (empty children) mark it as active 
        // the parent will inherit 
        if(in_array($v['id'], $ids) && isset($v['children']) && empty($v['children'])) {
            $v['branch_active'] = true;
        }
        else {
            $v['branch_active'] = false;
        }

        if(isset($v['children'])) {
            foreach($v['children'] as $kk => $vv) {
                self::highlightActiveTaxonomySubTreeIds($v['children'][$kk], $ids, $onlyActive, $simplified);
                if($v['children'][$kk]['branch_active']) {
                    $v['branch_active'] = true;
                }
                elseif($onlyActive) {
                    unset($v['children'][$kk]);
                }
            }
        }

        if($simplified) {
            $v = array_intersect_key($v, array_flip([
                'id', 
                'title', 
                'taxonomy_url', 
                'children',
                'branch_active', 
            ]));
        }

        if($onlyActive && !$v['branch_active']) {
            $v = null;
        }
    }
    
    public static function seedTaxonomyCodes()
    {
        $level = 0;
        $tree = self::getTaxonomyTree();
        foreach($tree as $k => $v) {
            self::codeTaxonomies($v, 1);    
        }
    }

    /**
     * Perform the coding of taxonomies 
     * 
     * @param array|collection $arr array of taxonomies 
     * @param int $level current level
     * @param string $currentCode the code of the current element, to prepend to the children 
     */
    public static function codeTaxonomies($arr, $level = 0, $currentCode = '') 
    {    
        $codes = range('A', 'Z');
        $x = 1;
        foreach($arr as $k => $v) {
            
            $code = str_pad($x, strlen($x) + $level-1, "0", STR_PAD_LEFT);
            $suffix = $codes[$v->type - 1];
            $code = $currentCode . '.' . $code;
            $v->taxonomy_code = $suffix . $code;
            $v->save();
            
            if(!empty($v->children)) {
                 self::codeTaxonomies($v->children, $level+1, $code); 
            }
            $x++;
        }
    }
}
