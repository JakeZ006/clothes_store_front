<?php

// Rules that, when broken, only show up in production.

arch('no debugging calls are left in the code')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

// Once config is cached in production, env() returns null everywhere except in config files.
arch('env() is only read in config files')
    ->expect('env')
    ->not->toBeUsed();
