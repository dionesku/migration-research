<?php namespace Nextico\User\Components;

use RainLab\User\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use ValidationException;
use Illuminate\Support\Facades\Redirect;
use Cms\Classes\ComponentBase;
use RainLab\User\Models\User as UserModel;

/**
 * Password reset workflow
 *
 * When a user has forgotten their password, they are able to reset it using
 * a unique token that, sent to their email address upon request.
 */
class UpdateAccount extends ComponentBase
{

    public $user;
    public $minPasswordLength;

    public function componentDetails()
    {
        return [
            'name'        => 'Update Account',
            'description' => 'Component to implement the logic for updating email and password '
        ];
    }


    public function onRun() 
    {
        if(!Auth::check()) {
            return Redirect::to('login');
        }
        $this->user = Auth::getUser();
        $this->minPasswordLength = UserModel::getMinPasswordLength();
    }

    /**
     * Perform the email and possibly password change  
     */
    public function onUpdateAccount()
    {
        $this->user = $user = Auth::getUser();
        $this->minPasswordLength = UserModel::getMinPasswordLength();

        $email = trim(post('email'));
        $password = trim(post('password'));

        $rules = [
            'email' => 'required|email', 
        ];

        // if the user changes the email, we need to check if the new one is not already used 
        if($email != $this->user->email) {
            $rules['email'] .= '|unique:users';
        }

        // if a password is provided, we need to validated it, otherwise just ignore 
        if(!empty($password)) {
            $rules['password'] = 'required|between:' . $this->minPasswordLength . ',255';
        }

        $validation = Validator::make(post(), $rules);
        if ($validation->fails()) {
            throw new ValidationException($validation);
        }

        $user->email = post('email');

        // if a password is provided, we need to validated it, otherwise just ignore 
        if(!empty($password)) {
            $user->password = post('password');
        }
        $user->forceSave();
        Auth::login($user);

        return Redirect::to('my-profile/edit');
    
    }
}
