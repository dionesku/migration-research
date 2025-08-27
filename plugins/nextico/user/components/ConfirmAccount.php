<?php namespace Nextico\User\Components;

use Auth;
use Lang;
use Mail;
use Validator;
use ValidationException;
use Redirect;
use RainLab\User\Components\ResetPassword as RainlabResetPassword;
use RainLab\User\Models\User as UserModel;

/**
 * Password reset workflow
 *
 * When a user has forgotten their password, they are able to reset it using
 * a unique token that, sent to their email address upon request.
 */
class ConfirmAccount extends RainlabResetPassword
{

    public $minPasswordLength;

    public function componentDetails()
    {
        return [
            'name'        => 'Profile Confirm',
            'description' => 'Component to implement the logic for confirming profiles based on given codes'
        ];
    }

    public function defineProperties()
    {
        return [
            'paramCode' => [
                'title'       => /*Reset Code Param*/'rainlab.user::lang.reset_password.code_param',
                'description' => /*The page URL parameter used for the reset code*/'rainlab.user::lang.reset_password.code_param_desc',
                'type'        => 'string',
                'default'     => 'code'
            ]
        ];
    }

    public function onRun() 
    {
        $this->minPasswordLength = UserModel::getMinPasswordLength();
    }

    //
    // AJAX
    //

    /**
     * Perform the password reset
     */
    public function onResetPassword()
    {
        $this->minPasswordLength = UserModel::getMinPasswordLength();

        $rules = [
            'code'     => 'required',
            'password' => 'required|between:' . $this->minPasswordLength . ',255'
        ];

        $validation = Validator::make(post(), $rules);
        if ($validation->fails()) {
            throw new ValidationException($validation);
        }

        $errorFields = ['code' => Lang::get(/*Invalid activation code supplied.*/'rainlab.user::lang.account.invalid_activation_code')];

        /*
         * Break up the code parts
         */
        $parts = explode('!', post('code'));
        if (count($parts) != 2) {
            throw new ValidationException($errorFields);
        }

        list($userId, $code) = $parts;

        if (!strlen(trim($userId)) || !strlen(trim($code)) || !$code) {
            throw new ValidationException($errorFields);
        }

        if (!$user = Auth::findUserById($userId)) {
            throw new ValidationException($errorFields);
        }

        if (!$user->attemptResetPassword($code, post('password'))) {
            throw new ValidationException($errorFields);
        }
        else {

            // force activate the user if they are not active already 
            $user->activation_code = null;
            $user->is_activated = true;
            $user->activated_at = $user->freshTimestamp();
            $user->forceSave();

            Auth::login($user);
            return Redirect::to('my-profile/edit');
        }
    }

    //
    // Helpers
    //

    /**
     * Returns a link used to reset the user account.
     * @return string
     */
    protected function makeResetUrl($code)
    {
        $params = [
            $this->property('paramCode') => $code
        ];

        if ($pageName = $this->property('resetPage')) {
            $url = $this->pageUrl($pageName, $params);
        }
        else {
            $url = $this->currentPageUrl($params);
        }

        if (strpos($url, $code) === false) {
            $url .= '?reset=' . $code;
        }

        return $url;
    }
}
