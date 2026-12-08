<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Service;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\glossary_tooltip\ValueObject\GlossaryTerm;

/**
 * Loads, prepares, and sorts published terms from the glossary vocabulary.
 */
class GlossaryTermManager {

  /**
   * The taxonomy vocabulary machine name for glossary terms.
   */
  public const string VOCABULARY_ID = 'glossary';

  /**
   * Maximum character length for a tooltip description before truncation.
   */
  public const int MAX_DESCRIPTION_LENGTH = 100;

  /**
   * Constructs a new GlossaryTermManager object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityRepositoryInterface $entityRepository
   *   The entity repository for resolving entity translations.
   */
  public function __construct(
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly EntityRepositoryInterface $entityRepository,
  ) {}

  /**
   * Loads and prepares published glossary terms sorted by name length.
   *
   * Terms are sorted in descending order of UTF-8 character length so that
   * longer multi-word terms are matched before shorter sub-terms.
   *
   * @return \Drupal\glossary_tooltip\ValueObject\GlossaryTerm[]
   *   An indexed array of prepared glossary term value objects.
   */
  public function getTerms(): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $tids = $storage->getQuery()
      ->condition('vid', self::VOCABULARY_ID)
      ->condition('status', 1)
      ->accessCheck(TRUE)
      ->execute();

    if ($tids === []) {
      return [];
    }

    $entities = $storage->loadMultiple($tids);
    $terms = [];

    foreach ($entities as $entity) {
      $term = $this->entityRepository->getTranslationFromContext($entity);

      $name = trim((string) $term->getName());
      $plainDescription = $this->normalizeDescription((string) $term->getDescription());

      if ($name === '' || $plainDescription === '') {
        continue;
      }

      $isTruncated = mb_strlen($plainDescription, 'UTF-8') > self::MAX_DESCRIPTION_LENGTH;
      if ($isTruncated) {
        $description = Unicode::truncate($plainDescription, self::MAX_DESCRIPTION_LENGTH, TRUE, TRUE);
        $url = $term->toUrl('canonical')->toString();
      }
      else {
        $description = $plainDescription;
        $url = NULL;
      }

      $terms[] = new GlossaryTerm(
        id: (int) $term->id(),
        name: $name,
        description: $description,
        isTruncated: $isTruncated,
        url: $url,
      );
    }

    usort(
      $terms,
      static fn (GlossaryTerm $a, GlossaryTerm $b): int => mb_strlen($b->name, 'UTF-8') <=> mb_strlen($a->name, 'UTF-8'),
    );

    return $terms;
  }

  /**
   * Converts an HTML term description into normalized plain text.
   *
   * @param string $rawDescription
   *   The raw HTML description from the taxonomy term.
   *
   * @return string
   *   Clean plain text with entities decoded, tags stripped, and whitespace
   *   collapsed.
   */
  protected function normalizeDescription(string $rawDescription): string {
    $plainText = Html::decodeEntities(strip_tags($rawDescription));
    $collapsed = preg_replace('/[\s\x{00A0}]+/u', ' ', $plainText);

    return trim($collapsed ?? $plainText);
  }

}
