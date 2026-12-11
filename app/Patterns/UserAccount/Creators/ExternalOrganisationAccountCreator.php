<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Design Pattern: Factory Method - Concrete Creator.
 */

namespace App\Patterns\UserAccount\Creators;

use App\Patterns\UserAccount\Products\AccountType;
use App\Patterns\UserAccount\Products\ExternalOrganisationAccount;

class ExternalOrganisationAccountCreator extends UserAccountCreator
{
    protected function createAccountType(): AccountType
    {
        return new ExternalOrganisationAccount;
    }
}
