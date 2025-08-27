<?php
namespace Nextico\Crawler\Classes;

use Illuminate\Support\Facades\Config;
use Nextico\Crawler\Classes\BaseParser;
use Nextico\Structure\Models\Taxonomy as TaxonomyModel;

class EthmigItemParser extends BaseParser
{
    public $apiId = 10;

    public $taxonomyList = null;

    public $config = [
        'mappings' => [
            'xml' => 'xmlRecord',
        ],
        'postParseCallback' => 'parseItemData',
    ];


    public function __construct($config = [])
    {
        $config = array_merge_recursive($this->config, $config);
        parent::__construct($this->apiId, $config);

    }

    public function parseItemData($itemData = [])
    {
        $xml = $itemData['xml'];
        $xml = simplexml_import_dom($xml);


        if ($this->taxonomyList === null) {
            $this->taxonomyList = TaxonomyModel::all()->pluck('id', 'title')->toArray();
        }

        $dataItem = [
            'type' => 10, // Data Set
        ];

        // $xml->docDscr->citation->titlStmt->titl;

        $dataItem['original_title'] = (string) $xml->docDscr->citation->titlStmt->titl;
        $dataItem['title'] = (string) $xml->stdyDscr->citation->titlStmt->titl; // English title
        $dataItem['dataset_id'] = (string) $xml->stdyDscr->citation->titlStmt->IDNo;


        $firstNameOption1 = (string) $xml->stdyDscr->citation->biblCit;
        $firstNameOption2 = (string) $xml->stdyDscr->othrStdyMat->relMat[0]->citation->biblCit;

        $author = [];

        if ($firstNameOption1 ?: $firstNameOption2) {
            $author['first_name'] = $firstNameOption1 ?: $firstNameOption2;
        }

        $organisationName = (string) $xml->stdyDscr->citation->prodStmt->producer;
        if ($organisationName) {
            $author['organisation_name'] = $organisationName;
        }

        if (!empty($author)) {
            $author['entity_role'] = 1;
            $dataItem['authors'][] = $author;
        }

        $dataItem['publisher_name'] = (string) $xml->stdyDscr->citation->distStmt->distrbtr;

        $urlId = (string) $xml->docDscr->citation->children('dc', true)->identifier;
        $dataItem['url'] = 'https://registry.ethmigsurveydatahub.eu/surveys/' . $urlId;
        // for debugging purposes
        $urlXml = 'https://registry.ethmigsurveydatahub.eu/api/xml-surveys/' . $urlId;

        // {Root}.stdyDscr.stdyInfo.sumDscr.collDate[1] event="end"
        $year = @(int) $xml->stdyDscr->stdyInfo->sumDscr->collDate[1];

        if ($year > 1900) {
            $dataItem['year'] = $year;
        }

        $dataItem['DOI'] = @(string) $xml->fileDscr->fileTxt->fileCitation->verStmt->version;

        $accessTypeText = (string) $xml->stdyDscr->dataAccs->setAvail->avlStatus;
        if (stripos($accessTypeText, 'Access to complete dataset: Yes, micro-data available for download/direct access by researchers') !== false) {
            $dataItem['access_type'] = '1'; // Open
        } elseif (stripos($accessTypeText, 'Access to complete dataset:') !== false) {
            $dataItem['access_type'] = '2'; // Restricted
        }

        $languages = Config::get('nextico.structure::language_codes');
        $languageName = (string) $xml->stdyDscr->othrStdyMat->relMat[1]->citation->children('dc', true)->language[0];

        $dataItem['language'] = array_search($languageName, $languages);

        $keywords = (array) $xml->stdyDscr->stdyInfo->subject->keyword;
        $keywords[] = 'Quantitative Survey Data';
        $keywords[] = 'Ethmig';
        $dataItem['keywords'] = $keywords;

        $topics = [
            157,
            261,
            215,
            221,
        ];

        foreach ($keywords as $keyword) {
            $topics = array_merge($topics, $this->gettopicsFromKeyword($keyword));
        }

        //docDscr.citation.dcterms:spatial
        $geographies1 = (string) $xml->docDscr->citation->children('dcterms', true)->spatial[0];

        if ($geographies1 == 'United Kingdom') {
            $geographies1 = 'United Kingdom Of Great Britain And Northern Ireland'; // this is the corresponding taxonomy name
        }

        // add the country taxonomy id to the list of topics/taxonomies
        if ($geographies1 && array_get($this->taxonomyList, $geographies1)) {
            $countryTaxonomyId = array_get($this->taxonomyList, $geographies1);
            $topics[] = $countryTaxonomyId;
        }

        // stdyDscr.stdyInfo.notes[0] subject="subsurvery"
        $geographies2 = @(string) $xml->stdyDscr->stdyInfo->notes->attributes()->subject;
        if ($geographies2 === 'subsurvey') {
            $topics[] = 233;
        }

        $geographies3 = (string) $xml->stdyDscr->stdyInfo->sumDscr->geogCover;

        if (preg_match('/\bContinental\b/i', $geographies3)) {
            $topics[] = 232;
        }
        if (preg_match('/\bInternational\b/i', $geographies3)) {
            $topics[] = 233;
        }
        if (preg_match('/\bNational\b/i', $geographies3)) {
            $topics[] = 234;
        }
        if (preg_match('/\bSubnational\b/i', $geographies3)) {
            $topics[] = 235;
        }
        if (preg_match('/\bUrban\b/i', $geographies3) || preg_match('/\bCities\b/i', $geographies3) || preg_match('/\bMunicipalities\b/i', $geographies3) || preg_match('/\bTowns\b/i', $geographies3)) {
            $topics[] = 236;
        }
        if (preg_match('/\bRural\b/i', $geographies3)) {
            $topics[] = 237;
        }

        $dataItem['topics'] = $topics;

        $dataItem['manual_submission'] = 1;
        $dataItem['layer_1'] = 1;
        $dataItem['source_type'] = 10;

        return $dataItem;
    }




    public function gettopicsFromKeyword($keyword)
    {
        $mappings = [
            "Asylum seekers and refugee issues" => [47, 29],
            "Citizenship and naturalization" => [94],
            "Consumption and/or leisure" => [72],
            "Demographic characteristics/behaviours" => [103],
            "Discrimination, racism and/or xenophobia" => [63],
            "Educational attainment/trajectory, human capital, skills" => [74, 108],
            "Family reunification, marriage, family relations" => [106],
            "Gender relations, gender identity, sexuality" => [79, 6],
            "Housing/housing access" => [110, 76, 89],
            "Health/health access" => [85, 86],
            "Human smuggling and trafficking" => [52, 60, 40],
            "Identity (ethnic, national, racial, religious) and belonging" => [64],
            "Income-related (and/or poverty)" => [110],
            "Interethnic contact and conflict" => [100],
            "Labour market integration" => [75, 73, 110],
            "Language skills/training" => [109, 108],
            "Leisure, sports, arts" => [67, 63],
            "Legal status/administrative situation" => [94, 81, 54],
            "Migration trajectory (past/future)" => [2],
            "Political inclusion and participation, and social/political attitudes" => [94],
            "Public attitudes about migration and migrants" => [65],
            "Reasons for migration/migration drivers" => [2],
            "Return migration" => [87, 42],
            "Social cohesion and/or civic engagement and/or networks" => [111, 101],
            "Space use, spatial consequences" => [89, 76],
            "Time use" => [67, 72, 75],
            "Transnational patterns (e.g. remittances, travel, engagement with ‘home’ country politics, etc.) and diasporas" => [80, 82, 111, 36],
            "Unaccompanied migrant minors" => [30, 107],
            "Religion" => [70],
        ];

        return $mappings[$keyword] ?? [];
    }


}
