<?php

use PHPUnit\Framework\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The callback you specified to be used to create tests that act on some
| given dataset. Here you can specify the class path and arguments to pass.
|
*/

uses(TestCase::class)->in(__DIR__);

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| Here you may define a set of expectations to run against your test cases.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is not really a framework, you can use global functions to
| help with your tests. Here you will find a list of those functions.
|
*/
