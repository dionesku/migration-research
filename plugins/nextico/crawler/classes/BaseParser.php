<?php namespace Nextico\Crawler\Classes;

use Config;
use October\Rain\Exception\ApplicationException;

class BaseParser {

    public $api;
    public $config;

    public function __construct($apiId, $config = []) {

        $api = Config::get('nextico.crawler::apis.' . $apiId);
        if(empty($api)) {
            throw new ApplicationException('Wrong API ID');
        }
        $this->api = $api;
        $this->config = $config;

    }

    /**
     * Parse the $data and extract the elements according to the config patterns
     * @param array $data
     * @return array
     * @throws ApplicationException
     */
    public function parse($data) {

        if(!isset($this->config['mappings']) || empty($this->config['mappings'])) {
            throw new ApplicationException('You must add the mappings array in the parser config!');
        }

        $returnData = [];
        foreach($this->config['mappings'] as $k => $v) {

            if(is_string($v)) {
                $returnData[$k] = $this->parseRecursive($data, $v);
            }
            else {
                $returnData[$k] = $this->parseRecursive($data, $v['path']);

                if(isset($v['callback']) && is_callable([$this, $v['callback']])) {
                    $returnData[$k] = $this->{$v['callback']}($returnData[$k]);
                }

                if(isset($v['childrenParser']) && !empty($returnData[$k])) {
                    $childrenParser = new $v['childrenParser']();

                    if(isset($v['singleChild']) && $v['singleChild']) {
                        $returnData[$k] = $childrenParser->parse($returnData[$k]);
                    }
                    else {
                        foreach($returnData[$k] as $kk => $vv) {
                            $returnData[$k][$kk] = $childrenParser->parse($vv);
                        }
                    }

                }
            }

        }

        // if we declared a post parse callback, run the data through it
        if(isset($this->config['postParseCallback']) && is_callable([$this, $this->config['postParseCallback']])) {
            $returnData = $this->{$this->config['postParseCallback']}($returnData);
        }

        return $returnData;


    }

    /**
     * Drill down in the $data array based on the $sourcePath
     * and extract the data at the end level of $sourcePath
     * @param array $data array of data from API etc.
     * @param type $sourcePath string or array of nested levels of keys from $data
     * @return array|string|void
     */
    public function parseRecursive($data, $sourcePath = [])
    {

        if(!is_array($sourcePath)) {
            $sourcePath = explode('>', $sourcePath);
        }
        if(!empty($data) && !empty($sourcePath)) {
            $k = trim(array_shift($sourcePath));
            if(isset($data[$k])) {
                return $this->parseRecursive($data[$k], $sourcePath);
            }
            return '';

        }
        return $data;

    }



}

