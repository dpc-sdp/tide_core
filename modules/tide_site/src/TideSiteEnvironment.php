<?php

namespace Drupal\tide_site;

/**
 * Platform-agnostic helpers for the hosting environment.
 */
class TideSiteEnvironment {

  /**
   * Environment variables that identify a production environment.
   *
   * Each variable is treated as production when its value is 'production'.
   * - LAGOON_GIT_BRANCH: Lagoon branch name.
   * - LAGOON_ENVIRONMENT_TYPE: Lagoon and AWS environment type.
   * - ENVIRONMENT_TYPE: AWS environment type.
   * - MARINA_ENVIRONMENT: AWS environment name.
   */
  const PRODUCTION_VARIABLES = [
    'LAGOON_GIT_BRANCH',
    'LAGOON_ENVIRONMENT_TYPE',
    'ENVIRONMENT_TYPE',
    'MARINA_ENVIRONMENT',
  ];

  /**
   * Checks whether the current environment is production.
   *
   * @param array|null $env
   *   Environment variables keyed by name. Defaults to the process
   *   environment.
   *
   * @return bool
   *   TRUE if any of the production variables is set to 'production'.
   */
  public static function isProduction(?array $env = NULL): bool {
    foreach (static::PRODUCTION_VARIABLES as $name) {
      $value = $env === NULL ? getenv($name) : ($env[$name] ?? FALSE);
      if (is_string($value) && strtolower(trim($value)) === 'production') {
        return TRUE;
      }
    }
    return FALSE;
  }

}
