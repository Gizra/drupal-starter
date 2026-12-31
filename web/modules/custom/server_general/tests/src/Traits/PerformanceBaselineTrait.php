<?php

declare(strict_types=1);

namespace Drupal\Tests\server_general\Traits;

use Drupal\Core\Cache\Cache;

/**
 * Shared logic for Gander performance baseline tests.
 *
 * Measures pages cold and warm, writes a timestamped JSON report and prints
 * a summary table. Kept identical across Gizra projects; the test class
 * supplies the driver and the page list.
 */
trait PerformanceBaselineTrait {

  /**
   * TRUE when this test run installed the performance_test module itself.
   */
  protected bool $installedPerformanceTest = FALSE;

  /**
   * Installs core's hidden performance_test module when not yet enabled.
   *
   * Needs $settings['extension_discovery_scan_tests'] = TRUE (see
   * settings.ddev.php) so the module can be discovered.
   */
  protected function installPerformanceTestModule(): void {
    if (!\Drupal::service('module_handler')->moduleExists('performance_test')) {
      \Drupal::service('module_installer')->install(['performance_test']);
      $this->installedPerformanceTest = TRUE;
    }
  }

  /**
   * Uninstalls the performance_test module when this run installed it.
   */
  protected function uninstallPerformanceTestModule(): void {
    if ($this->installedPerformanceTest) {
      \Drupal::service('module_installer')->uninstall(['performance_test']);
      $this->installedPerformanceTest = FALSE;
    }
  }

  /**
   * Collects cold and warm metrics per page, writes and prints the report.
   */
  protected function collectBaseline(array $pages): array {
    $results = [];
    foreach ($pages as $label => $path) {
      $this->flushAllCacheBins();
      $results[$label] = [
        'path' => $path,
        'cold' => $this->measure($path),
        'warm' => $this->measure($path),
      ];
      // A cold render of a real page cannot be query-free; zero means the
      // performance_test module is not collecting.
      $this->assertGreaterThan(0, $results[$label]['cold']['db_queries'], "No database queries recorded for a cold visit to $path.");
    }

    $report_file = $this->writeReport($results);
    fwrite(STDOUT, "\n" . $this->formatSummary($results) . "\nFull report: $report_file\n");
    return $results;
  }

  /**
   * Visits a path once and returns its performance metrics.
   */
  protected function measure(string $path): array {
    $seconds = NULL;
    $performance_data = $this->collectPerformanceData(function () use ($path, &$seconds): void {
      $start = microtime(TRUE);
      $this->drupalGet($path);
      $seconds = microtime(TRUE) - $start;
    });

    return [
      'page_load_seconds' => round($seconds, 2),
      'db_queries' => $performance_data->getQueryCount(),
      'cache_gets' => $performance_data->getCacheGetCount(),
      'cache_sets' => $performance_data->getCacheSetCount(),
      'cache_deletes' => $performance_data->getCacheDeleteCount(),
      'cache_tag_lookup_queries' => $performance_data->getCacheTagLookupQueryCount(),
      'cache_tag_invalidations' => $performance_data->getCacheTagInvalidationCount(),
      'stylesheets' => $performance_data->getStylesheetCount(),
      'stylesheet_bytes' => $performance_data->getStylesheetBytes(),
      'scripts' => $performance_data->getScriptCount(),
      'script_bytes' => $performance_data->getScriptBytes(),
    ];
  }

  /**
   * Flushes every cache bin, so the next request renders cold.
   */
  protected function flushAllCacheBins(): void {
    foreach (Cache::getBins() as $bin) {
      $bin->deleteAll();
    }
  }

  /**
   * Writes the full results as JSON and returns the file path.
   */
  protected function writeReport(array $results): string {
    $dir = DRUPAL_ROOT . '/sites/simpletest/performance';
    if (!is_dir($dir)) {
      mkdir($dir, 0775, TRUE);
    }
    $report = [
      'generated' => date('c'),
      'cache_backend' => get_class(\Drupal::cache()),
      'pages' => $results,
    ];
    $file = $dir . '/baseline-' . date('Ymd-His') . '.json';
    file_put_contents($file, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    return $file;
  }

  /**
   * Formats a plain-text summary table of the main metrics.
   */
  protected function formatSummary(array $results): string {
    $lines = [sprintf('%-12s %-5s %8s %9s %11s %11s %8s %8s', 'Page', 'Run', 'Load(s)', 'Queries', 'CacheGets', 'CacheSets', 'CSS', 'JS')];
    foreach ($results as $label => $data) {
      foreach (['cold', 'warm'] as $run) {
        $m = $data[$run];
        $lines[] = sprintf('%-12s %-5s %8.2f %9d %11d %11d %8d %8d', $label, $run, $m['page_load_seconds'], $m['db_queries'], $m['cache_gets'], $m['cache_sets'], $m['stylesheets'], $m['scripts']);
      }
    }
    return implode("\n", $lines);
  }

}
