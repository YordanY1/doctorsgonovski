<?php

use Composer\InstalledVersions;

return [

    /*
    |--------------------------------------------------------------------------
    | Release Token
    |--------------------------------------------------------------------------
    |
    | Pages left open across a deploy keep posting the snapshots they were
    | rendered with. Since Livewire 3.8.12 (and Filament's panel-origin check)
    | such a snapshot gets a bare 404 error modal when it lacks memo keys the
    | new release writes, when its page moved to another URL, or when the
    | detected scheme or host changed. A changed token rejects it with a 419
    | first, so the browser offers a refresh instead.
    |
    | The token follows the installed Livewire and Filament versions. Bump the
    | epoch in the same commit as a change that moves a page with Livewire
    | components to another URL or changes trusted proxies / URL detection.
    |
    | Livewire merges this file over its defaults, so add other options here
    | by hand: `livewire:publish --config` overwrites this file and resets
    | the token to Livewire's default.
    |
    */

    'release_token' => hash('xxh128', implode('|', [
        'epoch-1',
        InstalledVersions::getVersion('livewire/livewire'),
        InstalledVersions::getVersion('filament/filament'),
    ])),

];
