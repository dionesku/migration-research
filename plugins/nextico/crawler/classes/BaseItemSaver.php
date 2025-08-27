<?php namespace Nextico\Crawler\Classes;

use Nextico\Structure\Models\ItemBase;

class BaseItemSaver {
    
    public function __construct() {
        
    }
    
    public function saveItem($data, $importer = null) 
    {    
        $item = ItemBase::createItem($data, 'import', $importer);

        return $item;
    }
    
    
    
    
    
}
