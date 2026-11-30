<?php

use Illuminate\Support\Facades\Schema;

uses(Tests\AccountDatabaseTestCase::class);

it('does not expose the cancelled email verification pages or create their request table', function (string $method) {
    $this->{$method}('/account-email/confirm/11111111-1111-4111-8111-111111111111/'.str_repeat('a', 64))->assertNotFound();
    expect(Schema::hasTable('account_email_changes'))->toBeFalse();
    expect(Schema::hasIndex('users', 'users_pegawai_id_unique'))->toBeFalse();
})->with(['get', 'post']);
