<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Maps each role name to its Factory Method concrete creator.
 * Adding a new account type only needs a new creator class and one entry here.
 */

use App\Models\Role;
use App\Patterns\UserAccount\Creators\AdministratorAccountCreator;
use App\Patterns\UserAccount\Creators\ClubRepresentativeAccountCreator;
use App\Patterns\UserAccount\Creators\ExternalOrganisationAccountCreator;
use App\Patterns\UserAccount\Creators\StudentAccountCreator;

return [

    'creators' => [
        Role::STUDENT => StudentAccountCreator::class,
        Role::CLUB_REPRESENTATIVE => ClubRepresentativeAccountCreator::class,
        Role::ADMINISTRATOR => AdministratorAccountCreator::class,
        Role::EXTERNAL_ORGANISATION => ExternalOrganisationAccountCreator::class,
    ],

];
