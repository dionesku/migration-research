<?php namespace Nextico\Crawler\Classes\Common;

use Cache;
use Config;
use Illuminate\Support\Carbon;
use Log;

/**
 * Common functionality for crawling 
 * 
 */
class HtmlCleaner 
{
    
    /**
     * Cleanup different imported html content pieces based in the type of item attribute they represent 
     * 
     * @param string $key the field name from the ItemBase model 
     * @param string $html the content to be processed and cleaned 
     * 
     * @return string the processed html for the given field 
     */
    public static function cleanHtmlAttribute($key, $html, $url = '') 
    {

        if(!empty($url)) {
            $baseDomain = parse_url($url, PHP_URL_HOST);
        }

        if(in_array($key, ['table_of_contents'])) {
            $html = strip_tags($html, '<ol><ul><li><p><br>');
        }
        else {
            $html = strip_tags($html);
        }

        

        switch($key) {


            case 'authors': 

                $html = trim(str_ireplace('Edited by', '', $html));
                $html = trim(str_ireplace('By', '', $html));

                if(in_array($baseDomain, ['www.routledge.com', 'www.press.uillinois.edu', 'www.berghahnbooks.com'])) {
                    $parts = preg_split('#(,|\band\b)#im', $html);
                    $html = [];
                    foreach($parts as $name) {
                        $name = trim($name);
                        if(!empty($name)) {
                            $html[] = $name;
                        }
                    }
                }

                if($baseDomain == 'www.e-elgar.com') {
                    $parts = preg_split('#,#im', $html);
                    if(!empty($parts[0])) {
                        $html = [$parts[0]];
                    }
                    else {
                        $html = '';
                    }

                }

                // prepare the author data to be used in imports 
                // [
                //     [type] => 1
                //     [first_name] => John
                //     [last_name] => Doe
                //     [entity_role] => 1
                // ]
                if(!empty($html)) {

                    $authors = [];
                    if(!is_array($html)) {
                        $html = [$html]; 
                    }
                    foreach($html as $k => $v) {
                        $author = [];
                        $v = str_ireplace('&nbsp;', ' ', $v);

                        // use the preg_split with U modifier to catter for UTF8 encoded spaces 
                        // see https://stackoverflow.com/a/21390411
                        $parts = preg_split('#\s+#u', $v); 
                        
                        $author['last_name'] = array_pop($parts);
                        $author['first_name'] = implode(' ', $parts);
                        $author['type'] = 1;
                        $author['entity_role'] = 1;
                        $authors[] = $author;
                    }
                    $html = $authors;
                }

                break;


            case 'isbn': 
            case 'eisbn':
                
                $html = preg_replace('#[\D]+#i', '', $html);
                break;


            case 'doi': 

                $html = str_replace(['https://doi.org/', 'https://www.doi.org/'], '', $html);
                break;

            
            case 'total_number_of_pages':

                // special treatment for routledge values that come in the form 235 pages | 7 BW illustrations 
                $html = preg_replace('#\s+pages.+$#i', '', $html);

                $html = preg_replace('#[\D]+#i', '', $html);
                break;


            case 'volume': 

                $html = preg_replace('#[\D]+#i', '', $html);
                break;


            case 'online_publication_date': 
                
                if(!empty($html)) {

                    if($baseDomain == 'www.aup.nl') {
                        $html = str_replace(' ', '', $html);
                    }
                    $html = Carbon::parse($html);
                }
                break;


            case 'page_numbers': 
                
                $html = preg_replace('#^[\D]+#i', '', $html);
                $html = preg_replace('#[\D]+$#i', '', $html);
                break;


        }

        return $html;
    }
    
}