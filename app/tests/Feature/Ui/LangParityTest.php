<?php

it('has the same translation keys in eu and es (UX-11)', function () {
    $this->artisan('lang:check')->assertSuccessful();
});
