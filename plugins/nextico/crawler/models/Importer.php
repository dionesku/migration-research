<?php namespace Nextico\Crawler\Models;

use Model;
use Nextico\Structure\Models\ItemBase as ItemBaseModel;

/**
 * Model
 */
class Importer extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\SoftDelete;

    /**
     * An array of Nextico.Structure.ItemBase field that we want to map from the XLS files
     */
    public $itemFields = [
        'book_type',

        'title',
        'original_title',
        'subtitle',
        'original_subtitle',
        'abstract',
        'original_abstract',

        'authors',

        'issue',
        'volume',
        'page_numbers',
        'year',

        //'meta_data',

        'publisher_name',
        'publisher_url',

        'end_year',
        'doi',
        'issn',
        'eissn',
        'isbn',
        'eisbn',
        'lccn',
        'oclc',
        'url',
        'access_type',
        'language',
        'online_publication_date',
        'table_of_contents',
        'edition',
        'total_number_of_pages',
        'location',
        'parent_entity',
        'project_acronym',
        'project_id',
        'dataset_id',
        'organisation_id',
        'frequency',

        'taxonomy_topics',
        'keywords',
    ];

    protected $dates = ['deleted_at'];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_importers';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required',
        'import_file' => 'required'
    ];

    public $jsonable = [
        'params',
        'mappings',
    ];

    // attach the file to import
    public $attachOne = [
        'import_file' => 'System\Models\File',
    ];

    public function getItemsTypeOptions()
    {
        return ItemBaseModel::getTypesFrontend()->pluck('name', 'id');
    }
}
