<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Service;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\glossary_tooltip\ValueObject\GlossaryTerm;

/**
 * Replaces matching glossary terms in HTML with accessible tooltip markup.
 */
class GlossaryTextReplacer {

  use StringTranslationTrait;

  /**
   * XPath query matching eligible text nodes inside the HTML body.
   */
  protected const string TEXT_NODE_XPATH = "//body//text()[not(ancestor::a or ancestor::script or ancestor::style or ancestor::code or ancestor::pre or ancestor::textarea or ancestor::button or ancestor::*[contains(concat(' ', normalize-space(@class), ' '), ' glossary-tooltip ')])]";

  /**
   * Constructs a new GlossaryTextReplacer object.
   *
   * @param \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation
   *   The string translation service.
   */
  public function __construct(TranslationInterface $stringTranslation) {
    $this->stringTranslation = $stringTranslation;
  }

  /**
   * Scans HTML content and wraps matching glossary terms in tooltip markup.
   *
   * @param string $html
   *   The input HTML fragment.
   * @param \Drupal\glossary_tooltip\ValueObject\GlossaryTerm[] $terms
   *   The prepared glossary terms to match.
   *
   * @return string
   *   The processed HTML with matching terms wrapped in accessible tooltips.
   */
  public function replace(string $html, array $terms): string {
    if (trim($html) === '' || $terms === []) {
      return $html;
    }

    $sortedTerms = $terms;
    usort(
      $sortedTerms,
      static fn (GlossaryTerm $a, GlossaryTerm $b): int => mb_strlen($b->name, 'UTF-8') <=> mb_strlen($a->name, 'UTF-8'),
    );

    $termMap = [];
    $patterns = [];
    foreach ($sortedTerms as $term) {
      if ($term->name === '') {
        continue;
      }

      $lookupKey = mb_strtolower($term->name, 'UTF-8');
      if (isset($termMap[$lookupKey])) {
        continue;
      }

      $termMap[$lookupKey] = $term;
      $patterns[] = preg_quote($term->name, '/');
    }

    if ($patterns === []) {
      return $html;
    }

    $regex = '/(?<![\p{L}\p{N}])(' . implode('|', $patterns) . ')(?![\p{L}\p{N}])/iu';

    $dom = Html::load($html);
    $xpath = new \DOMXPath($dom);
    $textNodes = $xpath->query(self::TEXT_NODE_XPATH);

    if ($textNodes === FALSE || $textNodes->length === 0) {
      return Html::serialize($dom);
    }

    $nodes = [];
    foreach ($textNodes as $node) {
      if ($node instanceof \DOMText) {
        $nodes[] = $node;
      }
    }

    $counter = 0;
    foreach ($nodes as $textNode) {
      $parent = $textNode->parentNode;
      if ($parent === NULL) {
        continue;
      }

      $text = $textNode->nodeValue ?? '';
      if ($text === '') {
        continue;
      }

      $matchCount = preg_match_all($regex, $text, $matches, PREG_OFFSET_CAPTURE);
      if ($matchCount === FALSE || $matchCount === 0) {
        continue;
      }

      $fragment = $dom->createDocumentFragment();
      $offset = 0;

      foreach ($matches[0] as [$matchedText, $matchOffset]) {
        if ($matchOffset > $offset) {
          $fragment->appendChild($dom->createTextNode(substr($text, $offset, $matchOffset - $offset)));
        }

        $lookupKey = mb_strtolower($matchedText, 'UTF-8');
        $term = $termMap[$lookupKey] ?? NULL;
        if ($term !== NULL) {
          $counter++;
          $fragment->appendChild($this->createTooltipNode($dom, $term, $matchedText, $counter));
        }
        else {
          $fragment->appendChild($dom->createTextNode($matchedText));
        }

        $offset = $matchOffset + strlen($matchedText);
      }

      if ($offset < strlen($text)) {
        $fragment->appendChild($dom->createTextNode(substr($text, $offset)));
      }

      $parent->replaceChild($fragment, $textNode);
    }

    return Html::serialize($dom);
  }

  /**
   * Builds the accessible DOM node structure for a single glossary tooltip.
   *
   * @param \DOMDocument $dom
   *   The owning DOM document.
   * @param \Drupal\glossary_tooltip\ValueObject\GlossaryTerm $term
   *   The matched glossary term.
   * @param string $matchedText
   *   The original matched text preserving source casing.
   * @param int $counter
   *   A per-call incrementing counter to keep tooltip IDs unique.
   *
   * @return \DOMElement
   *   The wrapper span element containing the trigger button and tooltip popup.
   */
  protected function createTooltipNode(\DOMDocument $dom, GlossaryTerm $term, string $matchedText, int $counter): \DOMElement {
    $tooltipId = sprintf('glossary-tooltip-%d-%d', $term->id, $counter);

    $wrapper = $dom->createElement('span');
    $wrapper->setAttribute('class', 'glossary-tooltip');

    $trigger = $dom->createElement('button');
    $trigger->setAttribute('type', 'button');
    $trigger->setAttribute('class', 'glossary-tooltip__trigger');
    $trigger->setAttribute('aria-expanded', 'false');
    $trigger->setAttribute('aria-describedby', $tooltipId);
    $trigger->appendChild($dom->createTextNode($matchedText));
    $wrapper->appendChild($trigger);

    $popup = $dom->createElement('span');
    $popup->setAttribute('class', 'glossary-tooltip__popup');
    $popup->setAttribute('role', 'tooltip');
    $popup->setAttribute('id', $tooltipId);
    $popup->setAttribute('hidden', '');

    $description = $dom->createElement('span');
    $description->setAttribute('class', 'glossary-tooltip__description');
    $description->appendChild($dom->createTextNode($term->description));
    $popup->appendChild($description);

    if ($term->isTruncated && $term->url !== NULL) {
      $readMore = $dom->createElement('a');
      $readMore->setAttribute('class', 'glossary-tooltip__read-more');
      $readMore->setAttribute('href', $term->url);
      $readMore->appendChild($dom->createTextNode((string) $this->t('Read more')));
      $popup->appendChild($readMore);
    }

    $wrapper->appendChild($popup);

    return $wrapper;
  }

}
