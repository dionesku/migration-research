<?php

namespace Nextico\Crawler\Models;

use Config;
use Backend\Classes\FormField;
use October\Rain\Database\Collection;
use October\Rain\Exception\ApplicationException;
use Model;

/**
 * Model
 */
class Crawler extends Model
{
    use \October\Rain\Database\Traits\Validation;

    public $apiId;

    /**
     * @var array Validation rules
     */
    public $rules = [
        'title' => 'required',
        'type' => 'required',
    ];

    public $customMessages = [
        'type.required' => 'Please select an Crawler',
    ];

    public $fillable = [
        'type',
        'title',
        'params',
        'cron_active',
        'last_crawled_at',
    ];

    public $jsonable = [
        'params',
        'last_crawled_params',
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'nextico_crawler_crawlers';

    /**
     * Get the options for the ApiId drop-down field
     * 
     * @return type
     */
    public function getApiIdOptions()
    {
        $options = self::getApis()->pluck('name', 'id');
        return $options;
    }

    public static function getApis($apiId = null)
    {
        $apis = new Collection(Config::get('nextico.crawler::apis'));
        if ($apiId) {
            return $apis->where('id', $apiId)->first();
        }
        return $apis;
    }

    /**
     * Get the options for the CrawlerId drop-down field
     * 
     * @return type
     */
    public function getTypeOptions()
    {
        $crawlers = self::getCrawlers()->pluck('name', 'type')->toArray();
        return $crawlers;
    }

    public static function getCrawlers($crawlerType = null)
    {
        $crawlers = new Collection(Config::get('nextico.crawler::crawlers'));

        if ($crawlerType) {
            return $crawlers->where('type', $crawlerType)->first();
        }
        return $crawlers;
    }

    public static function getCrawlerInstance($crawlerType, $config = [])
    {

        $crawler = self::getCrawlers($crawlerType);
        if (empty($crawler)) {
            throw new ApplicationException('Invalid Crawler Alias');
        }
        $apiId = $crawler['apiId'];

        $crawlerClass = array_get($crawler, 'class');
        if (empty($crawlerClass)) {
            throw new ApplicationException('You need to specify the crawler class in the crawlers config!');
        }
        return new $crawlerClass($config);
    }
}
