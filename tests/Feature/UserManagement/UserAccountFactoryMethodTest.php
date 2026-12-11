<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\Role;
use App\Patterns\UserAccount\Creators\AdministratorAccountCreator;
use App\Patterns\UserAccount\Creators\ClubRepresentativeAccountCreator;
use App\Patterns\UserAccount\Creators\ExternalOrganisationAccountCreator;
use App\Patterns\UserAccount\Creators\StudentAccountCreator;
use App\Patterns\UserAccount\Creators\UserAccountCreator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

class UserAccountFactoryMethodTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<UserAccountCreator>, string, string, bool}>
     */
    public static function creators(): array
    {
        return [
            'student' => [StudentAccountCreator::class, Role::STUDENT, 'campus2026', false],
            'club representative' => [ClubRepresentativeAccountCreator::class, Role::CLUB_REPRESENTATIVE, 'campus2026', true],
            'administrator' => [AdministratorAccountCreator::class, Role::ADMINISTRATOR, 'Str0ng!Admin#2026', true],
            'external organisation' => [ExternalOrganisationAccountCreator::class, Role::EXTERNAL_ORGANISATION, 'campus2026', true],
        ];
    }

    #[DataProvider('creators')]
    public function test_each_concrete_creator_produces_its_own_account_type(
        string $creatorClass,
        string $expectedRole,
        string $password,
        bool $expectVerifiedEmail,
    ): void {
        /** @var UserAccountCreator $creator */
        $creator = new $creatorClass;

        $user = $creator->register([
            'name' => 'Test Person',
            'email' => "{$expectedRole}@Example.com",
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->assertInstanceOf(UserAccountCreator::class, $creator);
        $this->assertSame($expectedRole, $creator->roleName());
        $this->assertSame($expectedRole, $user->assignedRole->name);
        $this->assertSame($expectedRole, $user->role);
        $this->assertSame("{$expectedRole}@example.com", $user->email);
        $this->assertSame($expectVerifiedEmail, $user->email_verified_at !== null);
    }

    public function test_factory_method_is_abstract_on_the_creator_and_implemented_by_subclasses(): void
    {
        $this->assertTrue((new ReflectionMethod(UserAccountCreator::class, 'createAccountType'))->isAbstract());

        foreach (config('accounts.creators') as $creatorClass) {
            $method = new ReflectionMethod($creatorClass, 'createAccountType');
            $this->assertSame($creatorClass, $method->getDeclaringClass()->getName());
            $this->assertTrue(is_subclass_of($creatorClass, UserAccountCreator::class));
        }
    }

    public function test_config_maps_every_predefined_role_to_a_creator(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(Role::defaults()), array_keys(config('accounts.creators')));
    }

    public function test_product_specific_rules_apply_to_administrators(): void
    {
        $this->expectException(ValidationException::class);

        (new AdministratorAccountCreator)->register([
            'name' => 'Weak Admin',
            'email' => 'weak@example.com',
            'password' => 'campus2026',
            'password_confirmation' => 'campus2026',
        ]);
    }
}
