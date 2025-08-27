<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Comment;
use Nextico\Resoma\Models\Discussion;
use Nextico\Resoma\Models\DiscussionUser;
use October\Rain\Support\Facades\Flash;
use Auth;
use Redirect;
use System\Classes\CombineAssets;

class Comments extends ComponentBase {

	public function componentDetails() {
		return [
			'name' => 'Discussions comments',
			'description' => 'Show a list of comments for this discussion'
		];
	}

	public function defineProperties() {
		return [

			'discussionId' => [
				'title'       => 'Discussion ID',
				'description' => 'Select a discussion id to show comments for that discussion',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}

	public function onRun() {
		parent::onRun();

		$discussionId = $this->property('discussionId');

		if (empty($discussionId)) {
			return \Response::make($this->controller->run('404'), 404);
		}

		$this->page['discussion'] = $discussion = Discussion::with('comments')->find($discussionId);
		if (!$discussion instanceof Discussion) {
			return \Response::make($this->controller->run('404'), 404);
		}

		$this->addJs('/plugins/nextico/resoma/assets/js/tinymce/tinymce.min.js', 'core');
		$this->addJs('/plugins/nextico/resoma/assets/js/initTinyMce.js', 'core');
		$cssAssets = [
			"~/plugins/nextico/resoma/assets/css/style.css"
		];
		$this->addCss(CombineAssets::combine($cssAssets, base_path()));
	}

	public function onSubmitForm() {
		$user = Auth::getUser();
		if (empty($user)) {
			return Redirect::to( 'login' );
		}

		$discussion = Discussion::find(post('discussionId'));
		if (!$discussion instanceof Discussion) {
			return \Response::make($this->controller->run('404'), 404);
		}

//		die(var_dump(post()));
		if (!empty(post('commentId'))) {
			$comment = Comment::find(post('commentId'));
			if (!$comment instanceof Comment) {
				return Redirect::to( 'discussion/' . $discussion->id );
			}

			if ($comment->user_id != $user->id) {
				return Redirect::to( 'discussion/' . $discussion->id );
			}
		} else {
			$comment = new Comment();
			$comment->user_id = $user->id;
			$comment->discussion_id = $discussion->id;
			$added = true;
		}

		$comment->body = post('content');

		$discussionUser = DiscussionUser::where('discussion_id', $discussion->id)->where('user_id', $user->id)->get()->first();
		if (!$discussionUser instanceof DiscussionUser) {
			$discussionUser                = new DiscussionUser();
			$discussionUser->discussion_id = $discussion->id;
			$discussionUser->user_id       = $user->id;
			$discussionUser->save();
		}

		if ($comment->save()) {

			if (!empty($added)) {
				Flash::success( 'Comment added' );
			} else {
				Flash::success( 'Comment modified' );
			}

			return Redirect::to( 'discussion/' . $discussion->id );
		} else {
			Flash::error( 'There was an error saving the profile! Please try again!' );
		}
	}
}
