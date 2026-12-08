<?php

namespace Drupal\Tests\tide_site\Unit;

use Drupal\tide_site\TideSiteEnvironment;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for TideSiteEnvironment class.
 */
#[CoversClass(TideSiteEnvironment::class)]
#[Group('tide')]
class TideSiteEnvironmentTest extends UnitTestCase {

  /**
   * Tests isProduction() with a given environment.
   */
  #[DataProvider('providerIsProduction')]
  public function testIsProduction(array $env, bool $expected) {
    $this->assertSame($expected, TideSiteEnvironment::isProduction($env));
  }

  /**
   * Data provider for testIsProduction().
   */
  public static function providerIsProduction() {
    return [
      'nothing set' => [[], FALSE],
      'lagoon production branch' => [['LAGOON_GIT_BRANCH' => 'production'], TRUE],
      'lagoon develop branch' => [['LAGOON_GIT_BRANCH' => 'develop', 'LAGOON_ENVIRONMENT_TYPE' => 'development'], FALSE],
      'lagoon production type, other branch' => [['LAGOON_GIT_BRANCH' => 'master', 'LAGOON_ENVIRONMENT_TYPE' => 'production'], TRUE],
      'aws lagoon type only' => [['LAGOON_ENVIRONMENT_TYPE' => 'production'], TRUE],
      'aws environment type only' => [['ENVIRONMENT_TYPE' => 'production'], TRUE],
      'aws marina environment only' => [['MARINA_ENVIRONMENT' => 'production'], TRUE],
      'aws development' => [['MARINA_ENVIRONMENT' => 'develop', 'ENVIRONMENT_TYPE' => 'development', 'LAGOON_ENVIRONMENT_TYPE' => 'development'], FALSE],
      'ci' => [['LAGOON_ENVIRONMENT_TYPE' => 'ci'], FALSE],
      'case and whitespace' => [['ENVIRONMENT_TYPE' => ' Production '], TRUE],
      'empty value' => [['ENVIRONMENT_TYPE' => ''], FALSE],
      'similar value' => [['MARINA_ENVIRONMENT' => 'production-preview'], FALSE],
    ];
  }

  /**
   * Tests isProduction() reads the process environment by default.
   */
  public function testIsProductionReadsProcessEnvironment() {
    $saved = [];
    foreach (TideSiteEnvironment::PRODUCTION_VARIABLES as $name) {
      $saved[$name] = getenv($name);
      putenv($name);
    }

    try {
      $this->assertFalse(TideSiteEnvironment::isProduction());
      putenv('ENVIRONMENT_TYPE=production');
      $this->assertTrue(TideSiteEnvironment::isProduction());
    }
    finally {
      foreach ($saved as $name => $value) {
        putenv($value === FALSE ? $name : "$name=$value");
      }
    }
  }

}
