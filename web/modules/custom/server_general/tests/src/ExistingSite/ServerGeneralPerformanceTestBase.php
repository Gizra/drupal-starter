<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\ExistingSite;

use Behat\Mink\Driver\DriverInterface;
use Drupal\Tests\PerformanceTestTrait;

/**
 * Base class for performance tests based on core's Gander framework.
 *
 * Collects front-end metrics (asset counts and sizes) from Chrome's
 * performance log. With the tag1consulting/ddev-gander add-on installed
 * (which sets OTEL_COLLECTOR), traces are also sent to Grafana Tempo.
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
