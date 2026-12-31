<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\ExistingSite;

use Behat\Mink\Driver\DriverInterface;
use Drupal\Tests\PerformanceTestTrait;

/**
 * Base class for Gander performance tests.
 *
 * Collects metrics from Chrome's performance log; with the ddev-gander
 * add-on installed (OTEL_COLLECTOR set), traces go to Grafana Tempo.
 */
abstract class ServerGeneralPerformanceTestBase extends ServerGeneralSelenium2TestBase {

  use PerformanceTestTrait;

  /**
   * Required by PerformanceTestTrait; the existing site has no table prefix.
   */
  protected string $databasePrefix = '';

  /**
   * {@inheritdoc}
   */
  protected function getDriverInstance(): DriverInterface {
    if (!isset($this->driver)) {
      $capabilities = $this->getDriverCapabilities();
      $capabilities['goog:loggingPrefs'] = [
        'browser' => 'ALL',
        'performance' => 'ALL',
      ];
      $capabilities['goog:chromeOptions']['perfLoggingPrefs'] = [
        'traceCategories' => 'timeline,devtools.timeline,browser',
      ];
      $this->driver = new PerformanceChromeDriver('chrome', $capabilities, $this->getWebDriverUrl());
    }
    return $this->driver;
  }

}
