<?php

namespace Tests;

abstract class EmailChangeDatabaseTestCase extends AccountDatabaseTestCase
{
    protected bool $useAccountTransactions = false;
}
