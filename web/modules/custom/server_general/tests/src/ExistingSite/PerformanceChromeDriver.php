<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\ExistingSite;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Mink\WebdriverClassicDriver\WebdriverClassicDriver;

/**
 * Chrome driver that exposes the performance log to PerformanceTestTrait.
 *
 * Core's Gander trait expects the legacy Selenium2Driver API
 * (getWebDriverSession()->log()); this adapter provides that method on top
 * of the W3C WebdriverClassicDriver.
 */
class PerformanceChromeDriver extends WebdriverClassicDriver {

  /**
   * Returns a session-like object exposing log(), as the Gander trait needs.
   */
  public function getWebDriverSession(): object {
    $web_driver = $this->getWebDriver();
    return new class ($web_driver) {

      public function __construct(private readonly RemoteWebDriver $webDriver) {}

      /**
       * Fetches a browser log of the given type, e.g. 'performance'.
       */
      public function log(string $type): array {
        return $this->webDriver->manage()->getLog($type);
      }

    };
  }

}
