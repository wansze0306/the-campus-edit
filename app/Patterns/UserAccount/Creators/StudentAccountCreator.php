<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Design Pattern: Factory Method - Concrete Creator.
 */

namespace App\Patterns\UserAccount\Creators;

use App\Patterns\UserAccount\Products\AccountType;
use App\Patterns\UserAccount\Products\StudentAccount;

class StudentAccountCreator extends UserAccountCreator
{
    protected function createAccountType(): AccountType
    {
        return new StudentAccount;
    }
}
