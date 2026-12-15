<?php

namespace Datalogix\Guardian\Exceptions;

/**
 * A configuration that cannot work: most are found while the fortresses and plugins are set up or validated,
 * the others where it is first used, like a request, a migration or an e-mail sent.
 */
abstract class ConfigurationException extends GuardianException {}
