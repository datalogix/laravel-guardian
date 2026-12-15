<?php

namespace Datalogix\Guardian\Tests\Fixtures;

use Illuminate\Auth\Listeners\SendEmailVerificationNotification;

/**
 * The verification listener of Laravel, extended by the application: Guardian must still find it registered.
 */
class ExtendedVerificationListener extends SendEmailVerificationNotification {}
