<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
| Every test in tests/Feature runs on the application's TestCase. Test files that touch the database
| add `uses(RefreshDatabase::class);` at the top, so each test starts from empty tables.
*/

pest()->extend(TestCase::class)->in('Feature');
