<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Discussion;
use October\Rain\Support\Facades\Flash;
use Redirect;
use Auth;
use System\Classes\CombineAssets;

class DiscussionNew extends ComponentBase {

	public function componentDetails() {
		return [
			'name'        => 'New Discussion',
			'description' => 'Create a discussion from frontend'
		];
	}

	public function defineProperties() {
		return [

			'id' => [
				'title'       => 'Discussion ID',
				'description' => 'Select a discussion id to edit the subject & content for that discussion',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			]
		];
	}

	public function onRun() {
		parent::onRun();

		$this->addJs( '/plugins/nextico/resoma/assets/js/tinymce/tinymce.min.js', 'core' );
		$this->addJs( '/plugins/nextico/resoma/assets/js/initTinyMce.js', 'core' );
		$cssAssets = [
			"~/plugins/nextico/resoma/assets/css/style.css"
		];
		$this->addCss(CombineAssets::combine($cssAssets, base_path()));


		$user = Auth::getUser();

		if ( empty( $user ) ) {
			return Redirect::to( 'login' );
		}

		$id = $this->property( 'id' );
		if ( ! empty( $id ) ) {
			$discussion = Discussion::find( $id );
			if ( $discussion instanceof Discussion ) {

				//if this is not the author then redirect to main discussions page
				if ( $discussion->user_id != $user->id ) {
					return Redirect::to( 'discussions' );
				}

				$this->page['discussion'] = $discussion;
			}
		}

	}

	public function onSubmitForm() {
		$user = Auth::getUser();
		if (empty($user)) {
			return Redirect::to( 'login' );
		}

		if ( ! empty( post( 'discussionId' ) ) ) {
			$discussion = Discussion::find( post( 'discussionId' ) );
			if ( ! $discussion instanceof Discussion ) {
				return Redirect::to( 'discussions' );
			}


			//this user is not the author. he can not edit the post
			if ( $discussion->user_id != $user->id ) {
				return Redirect::to( 'discussions' );
			}

			$success = 'Discussion modified';
		} else {
			$discussion          = new Discussion();
			$discussion->user_id = $user->id;
			$success             = 'Discussion created';

		}

		$discussion->title       = post( 'subject' );
		$discussion->description = post( 'content' );

		if ( $discussion->save() ) {
			Flash::success( $success );

			return Redirect::to( 'discussion/' . $discussion->id );
		} else {
			Flash::error( 'There was an error saving the profile! Please try again!' );
		}

	}
}
