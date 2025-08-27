<?php

/**
 * API Route to expose the list of IMISCOE user IDs and their associated account activation urls 
 */
Route::get('/api/imiscoe-users', 'Nextico\User\Classes\UserApi@imiscoeUsers');

/**
 * API Route to expose the list of inactive user accounts 
 */
Route::get('/api/inactive-users/{format?}', 'Nextico\User\Classes\UserApi@inactiveUsers');

/**
 * API Route to expose the list of inactive user accounts 
 */
Route::get('/api/active-users-not-published/{format?}', 'Nextico\User\Classes\UserApi@activeUsersNoPublishedProfiles');

/**
 * API Route to expose the list of inactive user accounts 
 */
Route::get('/api/all-expert-profiles/{format?}', 'Nextico\User\Classes\UserApi@allExpertProfiles');