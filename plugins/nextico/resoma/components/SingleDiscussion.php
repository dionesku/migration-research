<?php


namespace Nextico\Resoma\Components;


use Cms\Classes\ComponentBase;
use Nextico\Resoma\Models\Comment;
use Nextico\Resoma\Models\Discussion;
use Nextico\Resoma\Models\DiscussionUser;
use Nextico\Resoma\Models\Topic;
use October\Rain\Support\Facades\Flash;
use RainLab\User\Models\User;
use Symfony\Component\HttpFoundation\Request;
use System\Classes\CombineAssets;
use Auth;
use Redirect;


class SingleDiscussion extends ComponentBase {

	public $discussion;

	public $isFollowing = FALSE;

	public $tabs = [
		'comments' => [
			'title'           => 'Comments',
			'onlyCurrentUser' => FALSE,
		],
		'users'    => [
			'title'           => 'Participating users',
			'onlyCurrentUser' => FALSE,
		]
	];

	public $activeTab = 'comments';


	public function componentDetails() {
		return [
			'name'        => 'Discussion',
			'description' => 'Show one discussion with comments'
		];
	}

	public function defineProperties() {
		return [

			'id'      => [
				'title'       => 'Discussion ID',
				'description' => 'Select an id to display the details page and items list for that Discussion',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			],
			'topicId' => [
				'title'       => 'Topic ID',
				'description' => 'Select a topic id to find the discussion association with that topic',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			],
			'action'  => [
				'title'       => 'Action',
				'description' => 'create custom action for single discussion page (i.e. follow)',
				'type'        => 'text',
				'required'    => FALSE,
				'default'     => '',
			],

		];
	}

	public function onRun() {
		parent::onRun();
		$this->setActiveTab();

		$user = Auth::getUser();


		$cssAssets = [
			"~/plugins/nextico/resoma/assets/css/style.css"
		];
		$this->addCss( CombineAssets::combine( $cssAssets, base_path() ) );

		$this->addJs( '/plugins/nextico/resoma/assets/js/tinymce/tinymce.min.js', 'core' );
		$this->addJs( '/plugins/nextico/resoma/assets/js/comment.js', 'core' );


		$id      = $this->property( 'id' );
		$topicId = $this->property( 'topicId' );
		$action  = $this->property( 'action' );

		if ( empty( $id ) && empty( $topicId ) ) {
			return \Response::make( $this->controller->run( '404' ), 404 );
		}

		//find discussion by id
		if ( ! empty( $id ) ) {
			$this->page['discussion'] = $this->discussion = Discussion::with( 'user' )->with( 'participatingUsers' )->find( $id );
		} else {
			//find discussion by topic id
			$topic = Topic::find( $topicId );
			if ( ! $topic instanceof Topic ) {
				return \Response::make( $this->controller->run( '404' ), 404 );
			}

			$this->page['discussion'] = $this->discussion = Discussion::with( 'user' )->with( 'participatingUsers' )->find( $topic->discussion_id );
		}

		if ( $this->discussion instanceof Discussion ) {
			$this->page['author'] = $this->discussion->user;

			$attachedToTopic = Topic::where('discussion_id', $this->discussion->id)->get()->first();
			if ($attachedToTopic instanceof Topic) {
				$this->page['attachedToTopic'] = $attachedToTopic;
			}
		}

		if ( empty( $this->discussion ) ) {
			return \Response::make( $this->controller->run( '404' ), 404 );
		}

		if ( ! empty( $user->id ) ) {
			$discussionUser = DiscussionUser::where( 'discussion_id', $this->discussion->id )->where( 'user_id',
				$user->id )->get()->first();
			if ( $discussionUser instanceof DiscussionUser ) {
				$this->isFollowing = TRUE;
			}
		} else {
			$this->isFollowing = FALSE;
		}

		if ( ! empty( $action ) ) {
			return $this->handleActions( $action, $this->discussion, $user );
		}

	}

	protected function handleActions( $action, Discussion $discussion, User $currentUser ) {
		if ( $action == 'follow' ) {
			$discussionUser = DiscussionUser::where( 'discussion_id', $discussion->id )->where( 'user_id',
				$currentUser->id )->get()->first();
			if ( ! $discussionUser instanceof DiscussionUser ) {
				$discussionUser                = new DiscussionUser();
				$discussionUser->discussion_id = $discussion->id;
				$discussionUser->user_id       = $currentUser->id;
				$discussionUser->save();
			} else {
				$discussionUser->delete();
			}

			return Redirect::to( 'discussion/' . $discussion->id );
		} elseif ( $action == 'deleteComment' ) {
			$commentId = get( 'commentID' );

			$comment = Comment::find( $commentId );
			if ( $comment instanceof Comment && $comment->user_id == $currentUser->id ) {
				$comment->delete();
				Flash::success( 'Comment deleted' );

				return Redirect::to( 'discussion/' . $discussion->id );
			}
		}
	}

	protected function setActiveTab() {
		$inputActiveTab  = input( 'tab', 'comments' );
		$activeTab       = isset( $this->tabs[ $inputActiveTab ] ) ? $inputActiveTab : 'comments';
		$this->activeTab = $activeTab;
	}
}
