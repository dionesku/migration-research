<?php

namespace Nextico\Resoma\Components;

use Nextico\Resoma\Models\Category;
use Nextico\Resoma\Models\Topic;

class ResomaTopics extends \Cms\Classes\ComponentBase {

	public $topics;

	public $categories;

	public $years;
	public $currentYear;

	public function componentDetails() {
		return [
			'name' => 'Resoma Topics',
			'description' => 'Retrieves a list of topics or a topic by id.'
		];
	}

	public function init() 
	{
		parent::init();

		$this->currentYear = date('Y');
	}

	public function onRun() {
		$this->addJs('/plugins/nextico/resoma/assets/js/topics.js', 'core');

		$this->page['pageCssAssets'] = [
			'~/plugins/nextico/content/assets/scss/issue-briefs.scss',
		];


		$topics = Topic::where('status', 1)
			->orderBy('year', 'desc')
			->orderBy('created_at', 'desc')
			->get();
		
			
		$this->topics = $this->separateCurrentYearTopics($topics);

		$this->categories = Category::where('status', 1)->get();
		$this->years = Topic::select('year')->distinct()->get();
		$this->currentYear = date('Y');
	}

	public function onFilter() {
		$reset = post('reset');

		$q = Topic::select( '*' );

		if (empty($reset) && $reset !== TRUE) {

			$year       = post( 'year' );
			$categoryId = post( 'category' );

			if ( ! empty( $categoryId ) && $categoryId != 'all') {
				$q->where( 'category_id', $categoryId );
			}

			if ( ! empty( $year ) && $year != 'all') {
				$q->where( 'year', $year );
			}
		}
		$topics = $q->where('status', 1)->orderBy('title', 'asc')->get();

		$this->topics = $this->separateCurrentYearTopics($topics);


		return [
			'#results-holder' => $this->renderPartial('@partials/topics-list-holder', compact('year')),
		];
	}

	function separateCurrentYearTopics($topics) 
	{
		$currentYear = date('Y');
		$currentYearTopics = collect($topics)->filter(function($item) use($currentYear) {
			return $item->year == $currentYear;
		});
		$olderTopics = collect($topics)->filter(function($item) use($currentYear) {
			return $item->year < $currentYear;
		});
		return compact('currentYearTopics', 'olderTopics');
	}
}
