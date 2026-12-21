<?php

namespace Drupal\Tests\tide_jira\Kernel;

use Consolidation\AnnotatedCommand\CommandData;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\tide_jira\Drush\Commands\TideJiraSanitizeCommands;
use Drush\Drush;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Tests that sql:sanitize removes Jira projects from taxonomy terms.
 *
 * @see \Drupal\tide_jira\Drush\Commands\TideJiraSanitizeCommands
 */
#[Group('tide_jira')]
#[RunTestsInSeparateProcesses]
class TideJiraSanitizeCommandsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'taxonomy',
  ];

  /**
   * The command output.
   */
  protected BufferedOutput $output;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->output = new BufferedOutput();
    // Drush loads dt() only when it runs as a command.
    if (!function_exists('dt')) {
      require_once dirname((new \ReflectionClass(Drush::class))->getFileName(), 2) . '/includes/output.inc';
    }
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');

    Vocabulary::create(['vid' => 'department', 'name' => 'Department'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_jira_project',
      'entity_type' => 'taxonomy_term',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_jira_project',
      'entity_type' => 'taxonomy_term',
      'bundle' => 'department',
    ])->save();
  }

  /**
   * Tests that every Jira project is removed and other values are kept.
   */
  public function testSanitizeRemovesJiraProjects(): void {
    $with_project = Term::create([
      'vid' => 'department',
      'name' => 'Department of Premier and Cabinet',
      'field_jira_project' => 'SDPSUP',
    ]);
    $with_project->save();
    // A second revision, so the revision table holds the value twice.
    $with_project->setNewRevision();
    $with_project->save();
    $without_project = Term::create(['vid' => 'department', 'name' => 'No project']);
    $without_project->save();

    // Load the term once so its values are in the entity caches.
    $this->assertSame('SDPSUP', Term::load($with_project->id())->get('field_jira_project')->value);

    $command = $this->createCommand();
    $messages = [];
    $command->messages($messages, new ArrayInput([]));
    $this->assertCount(1, $messages);

    $command->sanitize(NULL, $this->createMock(CommandData::class));

    $database = $this->container->get('database');
    $this->assertSame(0, (int) $database->select('taxonomy_term__field_jira_project')->countQuery()->execute()->fetchField());
    $this->assertSame(0, (int) $database->select('taxonomy_term_revision__field_jira_project')->countQuery()->execute()->fetchField());

    $term = Term::load($with_project->id());
    $this->assertTrue($term->get('field_jira_project')->isEmpty());
    $this->assertSame('Department of Premier and Cabinet', $term->label());
    $this->assertNotNull(Term::load($without_project->id()));
    $this->assertStringContainsString('Jira projects removed from 1 taxonomy terms.', $this->output->fetch());
  }

  /**
   * Builds the command the way Drush autowires it.
   */
  protected function createCommand(): TideJiraSanitizeCommands {
    $command = new TideJiraSanitizeCommands(
      $this->container->get('database'),
      $this->container->get('entity_type.manager'),
    );
    $command->setInput(new ArrayInput([]));
    $command->setOutput($this->output);
    return $command;
  }

}
