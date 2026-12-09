<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Plugin\Filter;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\glossary_tooltip\Service\GlossaryTermManager;
use Drupal\glossary_tooltip\Service\GlossaryTextReplacer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a text filter that wraps glossary terms in accessible tooltips.
 */
#[Filter(
  id: 'glossary_tooltip',
  title: new TranslatableMarkup('Glossary Tooltip'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  description: new TranslatableMarkup('Highlights published terms from the Glossary vocabulary and displays their descriptions in a tooltip.'),
)]
final class GlossaryTooltipFilter extends FilterBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs a new GlossaryTooltipFilter plugin.
   *
   * @param array<string, mixed> $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\glossary_tooltip\Service\GlossaryTermManager $termManager
   *   The glossary term manager service.
   * @param \Drupal\glossary_tooltip\Service\GlossaryTextReplacer $textReplacer
   *   The glossary text replacer service.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly GlossaryTermManager $termManager,
    protected readonly GlossaryTextReplacer $textReplacer,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * Creates an instance of the plugin.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container to pull out services used in the plugin.
   * @param array<string, mixed> $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   *
   * @return self
   *   Returns an instance of this plugin.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('glossary_tooltip.term_manager'),
      $container->get('glossary_tooltip.text_replacer'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode): FilterProcessResult {
    $originalText = (string) $text;
    $processedText = $originalText;
    $terms = $this->termManager->getTerms();

    if ($terms !== []) {
      $processedText = $this->textReplacer->replace($originalText, $terms);
    }

    $result = new FilterProcessResult($processedText);
    $result->addCacheTags(['taxonomy_term_list:' . GlossaryTermManager::VOCABULARY_ID]);
    $result->addCacheContexts(['languages:language_content']);

    if ($processedText !== $originalText) {
      $result->setAttachments([
        'library' => [
          'glossary_tooltip/tooltip',
        ],
      ]);
    }

    return $result;
  }

}
