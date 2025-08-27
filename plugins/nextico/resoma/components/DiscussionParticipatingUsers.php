<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Discussion;
use Nextico\Resoma\Models\DiscussionUser;

class DiscussionParticipatingUsers extends ComponentBase {

	public $discussion;

	public $participatingUsers;

	public function componentDetails() {
		return [
			'name' => 'Discussion - Participating users',
			'description' => 'Add a list of users that participate to this discussion'
		];
	}

	public function defineProperties() {
		return [

			'discussionId'      => [
				'title'       => 'Discussion ID',
				'description' => 'Select an discussion id to show participating users',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}

	public function onRun() {
		parent::onRun();

		$discussionId = $this->property('discussionId');

		$this->discussion = $discussion = Discussion::with('participatingUsers')->find($discussionId);

		if (!$this->discussion instanceof Discussion) {
			return \Response::make($this->controller->run('404'), 404);
		}

//		$this->participatingUsers = DiscussionUser::where('discussion_id', $discussionId)->get();

	}
}
