<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\ExistingSite;

/**
 * Performance tests for the Homepage.
 */
class ServerGeneralHomepagePerformanceTest extends ServerGeneralPerformanceTestBase {

  /**
   * Asserts the front page's asset budget via the Chrome performance log.
   */
  public function testFrontPage(): void {
    $performance_data = $this->collectPerformanceData(function (): void {
      $this->drupalGet('<front>');
    }, 'frontPage');

    // CI aggregates CSS/JS, local development serves individual files
    // (see the $is_ci block in settings.ddev.php).
    if (getenv('CI') === 'true') {
      $this->assertSame(4, $performance_data->getStylesheetCount());
      $this->assertSame(2, $performance_data->getScriptCount());
    }
    else {
      $this->assertSame(32, $performance_data->getStylesheetCount());
      $this->assertSame(19, $performance_data->getScriptCount());
    }
  }

}
