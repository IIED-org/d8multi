<?php

namespace Drupal\entity_embed\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityNullStorage;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Fake entity type.
 *
 * Drupal core before 11.1 reads the annotation, and later versions the
 * attribute.
 *
 * @todo Remove the annotation once the module requires Drupal 11.1.
 *
 * @ContentEntityType(
 *   id = "entity_embed_fake_entity",
 *   label = @Translation("Fake entity type"),
 *   handlers = {
 *     "storage" = "Drupal\Core\Entity\ContentEntityNullStorage",
 *   },
 *   internal = true,
 * )
 */
#[ContentEntityType(
  id: 'entity_embed_fake_entity',
  label: new TranslatableMarkup('Fake entity type'),
  handlers: [
    'storage' => ContentEntityNullStorage::class,
  ],
  internal: TRUE,
)]
class EntityEmbedFakeEntity extends ContentEntityBase {
}
