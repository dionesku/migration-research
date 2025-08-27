<?php
namespace Nextico\Crawler\Classes;

use Nextico\Crawler\Classes\WOSItemParser;
use Nextico\Crawler\Classes\WOSItemParserXML;

/**
 * Unique inteface for both XML and JSON parsers
 * to be used in the WosImportItemsBulk command and other places
 */
class WOSItemParserGeneric
{

    public $wosItemParser;
    public $wosItemParserXml;

    public function __construct($config = [])
    {
        $this->wosItemParser = new WOSItemParser();
        $this->wosItemParserXml = new WOSItemParserXML();
    }

    public function parseItem($item)
    {
        $wosItemData = [];

        // try json data first since this is newer
        try {
            if (!empty($item->raw_json)) {
                $item->raw_json = json_decode($item->raw_json, true);
                if (!empty($item->raw_json)) {
                    $wosItemData = $this->wosItemParser->parseItemData($item->raw_json);
                } else {
                    $msg = 'Wrong raw_json data for item: ' . json_encode($item);
                    // dump($msg);
                    traceLog($msg);
                }
            }
        } catch (\Throwable $th) {
            traceLog($th->getMessage());
        }

        // if the parsing failed, try to parse the raw_xml
        if (empty($wosItemData)) {
            try {
                $wosItemData = $this->wosItemParserXml->parseItemData($item->raw_xml);
            } catch (\Throwable $th) {
                $msg = 'Wrong raw_xml data for item: ' . json_encode($item) . ' !!! Error: ' .  $th->getMessage();
                dump($msg);
                traceLog($msg);
            }
        }

        if (empty($wosItemData)) {
            traceLog('Could not parse item data: ' . json_encode($item));
        }

        return $wosItemData;
    }


}

