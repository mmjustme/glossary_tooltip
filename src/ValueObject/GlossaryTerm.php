<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\ValueObject;

/**
 * Immutable data transfer object representing a prepared glossary term.
 */
final readonly class GlossaryTerm {

  /**
   * Constructs a new GlossaryTerm object.
   *
   * @param int $id
   *   The taxonomy term ID.
   * @param string $name
   *   The trimmed taxonomy term name.
   * @param string $description
   *   The plain-text description, truncated to 100 characters if longer.
   * @param bool $isTruncated
   *   TRUE if the original plain-text description exceeded 100 characters.
   * @param string|null $url
   *   The canonical URL to the term page when truncated, or NULL otherwise.
   */
  public function __construct(
    public int $id,
    public string $name,
    public string $description,
    public bool $isTruncated,
    public ?string $url,
  ) {}

}
