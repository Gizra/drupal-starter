<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\ExistingSite;

use Drupal\Tests\server_general\Traits\PerformanceBaselineTrait;

/**
 * Collects a cold + warm Gander performance baseline for key pages.
 *
 * On-demand (skipped unless PERFORMANCE_TEST=1); writes a timestamped JSON
 * report to web/sites/simpletest/performance/. Run with:
 *
 * @code
 * ddev exec 'PERFORMANCE_TEST=1 vendor/bin/phpunit -c phpunit.xml.dist \
 *   web/modules/custom/server_general/tests/src/ExistingSite/ServerGeneralPerformanceBaselineTest.php'
 * @endcode
 *
 * @group performance
 * @group sequential
 */
class ServerGeneralPerformanceBaselineTest extends ServerGeneralPerformanceTestBase {

  use PerformanceBaselineTrait;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    if (!getenv('PERFORMANCE_TEST')) {
      $this->markTestSkipped('On-demand performance baseline; set PERFORMANCE_TEST=1 to run it.');
    }
    parent::setUp();
    $this->installPerformanceTestModule();
  }

  /**
   * {@inheritdoc}
   */
  public function tearDown(): void {
    if (!getenv('PERFORMANCE_TEST')) {
      // setUp() skipped before the parent ran; there is nothing to tear down.
      return;
    }
    $this->uninstallPerformanceTestModule();
    parent::tearDown();
  }

  /**
   * Collects cold- and warm-cache metrics for each key page.
   */
  public function testCollectBaseline(): void {
    $this->collectBaseline($this->getPages());
  }

  /**
   * Returns the pages to measure, as label => path.
   *
   * Content pages are the newest published node of their type; the chosen
   * path is recorded in the report.
   */
  protected function getPages(): array {
    $pages = [
      'Homepage' => '/',
    ];
    foreach (['news' => 'News', 'landing_page' => 'Landing page'] as $bundle => $label) {
      $nids = \Drupal::entityQuery('node')
        ->condition('type', $bundle)
        ->condition('status', 1)
        ->sort('nid', 'DESC')
        ->range(0, 1)
        ->accessCheck(TRUE)
        ->execute();
      if ($nids) {
        $node = \Drupal::entityTypeManager()->getStorage('node')->load(reset($nids));
        $pages[$label] = $node->toUrl()->toString();
      }
    }
    return $pages;
  }

}
