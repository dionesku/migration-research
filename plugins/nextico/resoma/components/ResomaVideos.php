<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Video;

class ResomaVideos extends ComponentBase {

	public $items;

	public function componentDetails() {
		return [
			'name' => 'Resoma Videos',
			'description' => 'Insert a list of Resoma videos'
		];
	}

	public function onRun() {
		parent::onRun();

		$this->page['pageCssAssets'] = [
			'~/plugins/nextico/content/assets/scss/videos.scss',
		];

		$this->items = Video::where('status', 1)->orderBy('created_at', 'desc')->get();

	}
}
