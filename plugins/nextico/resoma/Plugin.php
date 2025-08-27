<?php namespace Nextico\Resoma;

use Nextico\Structure\Models\Expert;
use RainLab\User\Models\User;
use System\Classes\PluginBase;

class Plugin extends PluginBase {
	public function registerComponents() {
		return [
			'Nextico\Resoma\Components\ResomaTopics' => 'resomaTopics',
    		'Nextico\Resoma\Components\ResomaTopic' => 'resomaTopic',
    		'Nextico\Resoma\Components\ResomaVideos' => 'resomaVideos',
    		'Nextico\Resoma\Components\ResomaPublications' => 'resomaPublications',
    		'Nextico\Resoma\Components\Discussions' => 'discussions',
    		'Nextico\Resoma\Components\SingleDiscussion' => 'singleDiscussion',
    		'Nextico\Resoma\Components\DiscussionNew' => 'discusionNew',
    		'Nextico\Resoma\Components\Comments' => 'discussionComments',
    		'Nextico\Resoma\Components\DiscussionParticipatingUsers' => 'discussionParticipatingUsers'
	    ];
    }

	public function registerPageSnippets() {
		return [
			'Nextico\Resoma\Components\ResomaTopics' => 'resomaTopics',
    		'Nextico\Resoma\Components\ResomaTopic' => 'resomaTopic',
    		'Nextico\Resoma\Components\ResomaVideos' => 'resomaVideos',
    		'Nextico\Resoma\Components\ResomaPublications' => 'resomaPublications',
    		'Nextico\Resoma\Components\Discussions' => 'discussions',
    		'Nextico\Resoma\Components\SingleDiscussion' => 'singleDiscussion',
			'Nextico\Resoma\Components\DiscussionNew' => 'discusionNew',
			'Nextico\Resoma\Components\Comments' => 'discussionComments',
			'Nextico\Resoma\Components\DiscussionParticipatingUsers' => 'discussionParticipatingUsers'
	    ];
    }

	public function registerSettings() {
	}

	public function registerMarkupTags()
	{
		return [
			'functions' => [
				'formatDate' => function ($date) {return $this->formatdate($date);},
				'expertByUser' => function ($user) {return $this->getExpertByUser($user);},
				'youtubeEmbedCodeFromWatchUrl' => function ($youtubeUrl) {return $this->getYoutubeEmbedCodeFromWatchUrl($youtubeUrl);}
			],
		];
	}

	private function formatDate(\DateTime $dateTime, $withTime = false) {
		$date = $dateTime->format('d/m/Y');
		$tomorrow = new \DateTime("+1 day");

		if ( $date == date( 'd/m/Y' ) ) {
			$date = 'Today';
		} else if ( $date == $tomorrow->format('d/m/Y') ) {
			$date = 'Tomorrow';
		} else {
			$date = $dateTime->format('jS M Y');
		}

		$mins   = $dateTime->format( 'H:i' );

		return $withTime == true ? $date . ', ' . $mins : $date;
	}

	public function getExpertByUser(User $user) {
		return Expert::where('user_id', $user->id)->where('public', 1)->with('avatar')->get()->first();
	}

	public function getYoutubeEmbedCodeFromWatchUrl($youtubeUrl) {
		if (stripos($youtubeUrl, 'embed') !== false ) {
			return $youtubeUrl;
		}

		// validate the url before proceeding, otherwise the script crashes on the next step 
		// if url is empty or invalid 
		if(empty($youtubeUrl) || !filter_var($youtubeUrl, FILTER_VALIDATE_URL)) {
			return $youtubeUrl;
		}

		$url = parse_url($youtubeUrl);
		parse_str($url['query'], $params);
		$embedUrl = $url['scheme'].'://'.$url['host'].'/embed/'.$params['v'];

		return $embedUrl;

	}
}
