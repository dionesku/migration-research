<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Category;
use Nextico\Resoma\Models\Topic;
use Nextico\Structure\Classes\Search as SearchClass;
use Nextico\Structure\Components\Search as SearchComponent;
use System\Classes\CombineAssets;

class ResomaTopic extends ComponentBase {

	public $topic;
	public $topicTwitterThreadUrl;
	public $twitterHashtag = '';
	public $topicItems = [];

	public $tabs = [
		'description' => [
			'title' => 'Description',
			'onlyCurrentUser' => false,
		],
		'discussion' => [
			'title' => 'Discussion on Topic',
			'onlyCurrentUser' => false,
		], 
		'topic-research' => [
			'title' => 'Related items from the Migration Research Hub',
			'onlyCurrentUser' => false,
		],
		'resources' => [
			'title' => 'Resources',
			'onlyCurrentUser' => false,
		],
	];

	public $activeTab = 'description';


	public function componentDetails() {
		return [
			'name'        => 'Resoma Topic',
			'description' => 'Show one Resome topic'
		];
	}

	public function defineProperties() {
		return [

			'id' => [
				'title'       => 'Topic ID',
				'description' => 'Select an id to display the details page and items list for that Topic',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}

	public function onRun() {
		parent::onRun();
		$this->setActiveTab();

		$this->addCss("/plugins/nextico/resoma/assets/css/style.css");

		$id = $this->property('id');

		if (!empty($id)) {
			$topic = Topic::find($id);
			if (!$topic instanceof Topic) {
				$topic = Topic::where('slug', $id)->get()->first();
			}

			if ($topic instanceof Topic) {
				$this->page['topic'] = $this->topic = $topic;
				$this->page['meta_title'] = 'Topic: '.$topic['title'];
				$this->page->title = $topic['title'];

				// if($topic->taxonomy_id) {
				// 	$searchClass = new SearchClass();
				// 	$this->topicItems = $searchClass->getAdvancedSearchResults([
				// 		'taxonomy_id' => $topic->taxonomy_id, 
				// 	], 1, 5);
					
				// }

				$searchQuery = trim($topic->search_query);

				if(!empty($searchQuery)) {
					parse_str($searchQuery, $searchParams);
					if(!empty($searchParams)) {
						$searchClass = new SearchClass();
						$this->topicItems = $searchClass->getAdvancedSearchResults($searchParams, 1, 10);
					}
				}

				$this->twitterHashtag = urlencode(trim(str_replace('#', '', strip_tags($topic->twitter_thread))));

			}
		}

		if (empty($this->topic)) {
			return \Response::make($this->controller->run('404'), 404);
		}
	}

	public function onLoadItemTaxonomy() 
	{
		$searchComponent = new SearchComponent();
		return $searchComponent->onLoadItemTaxonomy();
	}

	protected function setActiveTab()
	{
		$inputActiveTab = input('tab', 'description');
		$activeTab = isset($this->tabs[$inputActiveTab]) ? $inputActiveTab : 'description';
		$this->activeTab = $activeTab;
	}
}
