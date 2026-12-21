<?php

declare(strict_types=1);

namespace Drupal\tide_jira\Drush\Commands;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Drush\Commands\sql\sanitize\SanitizePluginInterface;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Clears Jira projects from taxonomy terms during sql:sanitize.
 *
 * A database copied from production keeps every department's Jira project, so
 * content moderation in that copy would create real tickets in Jira. Without a
 * project, tide_jira queues no ticket. To test the Jira integration on a
 * sanitized copy, set a project on the department again.
 */
final class TideJiraSanitizeCommands extends DrushCommands implements SanitizePluginInterface {

  use AutowireTrait;

  /**
   * The data and revision tables of field_jira_project, data table first.
   */
  const TABLES = [
    'taxonomy_term__field_jira_project',
    'taxonomy_term_revision__field_jira_project',
  ];

  /**
   * Constructs a TideJiraSanitizeCommands object.
   */
  public function __construct(
    protected Connection $database,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct();
  }

  /**
   * Removes all Jira project values from taxonomy terms.
   */
  #[CLI\Hook(type: HookManager::POST_COMMAND_HOOK, target: 'sql:sanitize')]
  public function sanitize($result, CommandData $commandData): void {
    $ids = $this->database->select(self::TABLES[0], 't')
      ->fields('t', ['entity_id'])
      ->distinct()
      ->execute()
      ->fetchCol();

    foreach (self::TABLES as $table) {
      $this->database->truncate($table)->execute();
    }

    if ($ids) {
      $this->entityTypeManager->getStorage('taxonomy_term')->resetCache($ids);
      Cache::invalidateTags(array_map(fn($id) => 'taxonomy_term:' . $id, $ids));
    }

    $this->io()->success(dt('Jira projects removed from @count taxonomy terms.', ['@count' => count($ids)]));
  }

  /**
   * Describes this sanitization before the user confirms.
   */
  #[CLI\Hook(type: HookManager::ON_EVENT, target: 'sql-sanitize-confirms')]
  public function messages(&$messages, InputInterface $input): void {
    $messages[] = dt('Remove Jira projects from taxonomy terms, so tide_jira creates no tickets.');
  }

}
