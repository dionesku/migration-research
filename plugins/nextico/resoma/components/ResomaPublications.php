<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Publication;
use Nextico\Resoma\Models\Topic;
use System\Classes\CombineAssets;

//use Nextico\Content\Models\Publication;

class ResomaPublications extends ComponentBase {

	public $items;

	public function componentDetails() {
		return [
			'name' => 'Resoma Publications',
			'description' => 'Insert a list of Resoma publications for a given topic'
		];
	}

	public function defineProperties() {
		return [

			'topicId' => [
				'title'       => 'Topic ID',
				'description' => 'Topic ID',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}

	public function onRun() {
		parent::onRun();

		$cssAssets = [
			'~/plugins/nextico/content/assets/scss/issue-briefs.scss',
		];

		$this->addCss(CombineAssets::combine($cssAssets, base_path()));


		$topicSlug = $this->property('topicId');
		$topic = Topic::where('slug', $topicSlug)->get()->first();

		$this->items = Publication::where('status', 1)->with('attachment')->where('topic_id', $topic->id)->get();
//		$this->items = Publication::orderBy('updated_at', 'desc')->with('attachment')->get();

	}
}
