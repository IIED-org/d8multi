<?php

namespace Drupal\Tests\entity_embed\Kernel;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\entity_embed\EntityEmbedBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\ErrorHandler\BufferingLogger;

/**
 * Tests the display settings handling of the entity embed builder.
 *
 * @group entity_embed
 */
#[Group('entity_embed')]
#[RunTestsInSeparateProcesses]
#[CoversClass(EntityEmbedBuilder::class)]
class EntityEmbedBuilderTest extends EntityEmbedFilterTestBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    $container->register(BufferingLogger::class)->addTag('logger');
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig('system');
  }

  /**
   * Tests that empty display settings are rendered without logging a warning.
   *
   * Content saved before 8.x-1.8 can have an empty attribute.
   */
  public function testEmptyDisplaySettings() {
    $this->applyFilter($this->createEmbedCode([
      'data-entity-type' => 'node',
      'data-entity-uuid' => static::EMBEDDED_ENTITY_UUID,
      'data-entity-embed-display' => 'entity_reference:entity_reference_entity_view',
      'data-entity-embed-display-settings' => '',
    ]));
    $this->assertCount(1, $this->cssSelect('div.embedded-entity'));
    $this->assertSame([], $this->getInvalidDisplaySettingsLogs());
  }

  /**
   * Tests that invalid display settings are still logged as a warning.
   */
  public function testInvalidDisplaySettings() {
    $this->applyFilter($this->createEmbedCode([
      'data-entity-type' => 'node',
      'data-entity-uuid' => static::EMBEDDED_ENTITY_UUID,
      'data-entity-embed-display' => 'entity_reference:entity_reference_entity_view',
      'data-entity-embed-display-settings' => 'foo',
    ]));
    $this->assertCount(1, $this->cssSelect('div.embedded-entity'));
    $this->assertCount(1, $this->getInvalidDisplaySettingsLogs());
  }

  /**
   * Gets the logged invalid display settings warnings.
   *
   * @return array
   *   The matching log entries.
   */
  protected function getInvalidDisplaySettingsLogs(): array {
    $logs = $this->container->get(BufferingLogger::class)->cleanLogs();
    return array_values(array_filter($logs, fn (array $log) => str_contains($log[1], 'Invalid display settings')));
  }

}
