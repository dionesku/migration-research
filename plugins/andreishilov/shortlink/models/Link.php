<?php namespace AndreiShilov\ShortLink\Models;


/**
 * Link
 */
class Link extends \Model
{
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string The database table used by the model.
     */
    public $table = 'andreishilov_shortlink_links';

    public $primaryKey = 'code';

    public $incrementing = false;

    public $attributeNames = [
        'code' => 'andreishilov.shortlink::lang.models.link.attributes.code',
        'link' => 'andreishilov.shortlink::lang.models.link.attributes.link',
    ];

    public $rules = [
        'code' => 'required|unique:andreishilov_shortlink_links,code|between:3,7',
        'link' => 'required|unique:andreishilov_shortlink_links,link',
    ];
}
