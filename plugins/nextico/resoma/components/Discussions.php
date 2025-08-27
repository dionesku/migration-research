<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Discussion;
use Nextico\Resoma\Models\DiscussionUser;
use System\Classes\CombineAssets;
use Auth;


class Discussions extends ComponentBase {

	public $discussions;

	public function componentDetails() {
		return [
			'name' => 'Discussions',
			'description' => 'Main list of discussions'
		];
	}

	public function defineProperties() {
		return [

			'ownDiscussions' => [
				'title'       => 'Only where user is participating',
				'description' => 'Show only discussions to which the user is participating',
				'type'        => 'checkbox',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}


	public function onRun() {
		parent::onRun();

		$user = Auth::getUser();

		$cssAssets = [
			"~/plugins/nextico/resoma/assets/css/style.css",
			'~/plugins/nextico/content/assets/scss/issue-briefs.scss'
		];
		$this->addCss(CombineAssets::combine($cssAssets, base_path()));

		if ($this->property('ownDiscussions') == 1) {
			$participating = DiscussionUser::where('user_id', $user->id)->get();
			$ids = [];
			foreach ($participating as $item) {
				$ids[] = $item->discussion_id;
			}
			$this->discussions = Discussion::with('participatingUsers')->find($ids);
		} else {
			$this->discussions = Discussion::with('participatingUsers')->get();
		}
	}
}
