<?php

declare(strict_types=1);

namespace Drupal\Tests\tide_edit_protection\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\tide_edit_protection\Plugin\Action\TideBreakLock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests who can break a content lock.
 *
 * Breaking a lock needs the "break content lock" permission or ownership of
 * the lock, and update access to the entity. Update access is where site
 * restrictions apply, so a user can't break locks on another site's content.
 */
#[Group('tide_edit_protection')]
#[RunTestsInSeparateProcesses]
class BreakLockAccessTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'content_lock',
    'field',
    'filter',
    'node',
    'system',
    'text',
    'tide_edit_protection',
    'user',
  ];

  /**
   * The locked node.
   */
  protected NodeInterface $node;

  /**
   * The user who holds the lock in most cases.
   */
  protected AccountInterface $lockOwner;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installSchema('content_lock', ['content_lock']);
    $this->installConfig(['content_lock', 'filter', 'node']);

    // Take uid 1, so no test user is the super user.
    $this->createUser();

    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $this->config('content_lock.settings')->set('types.node', ['*'])->save();
    // The break lock route only exists for entity types with locking enabled.
    $this->container->get('router.builder')->rebuild();

    $this->lockOwner = $this->createUser(['access content', 'edit any page content']);
    $this->node = Node::create(['type' => 'page', 'title' => 'Locked page']);
    $this->node->save();
  }

  /**
   * Provides users and whether they may break the lock.
   *
   * @return array<string, array{0: string[], 1: bool, 2: bool}>
   *   Permissions, whether the user holds the lock, and the expected result.
   */
  public static function providerBreakLockAccess(): array {
    return [
      'break permission and update access' => [
        ['access content', 'break content lock', 'edit any page content'],
        FALSE,
        TRUE,
      ],
      'break permission without update access' => [
        ['access content', 'break content lock'],
        FALSE,
        FALSE,
      ],
      'update access without break permission' => [
        ['access content', 'edit any page content'],
        FALSE,
        FALSE,
      ],
      'lock owner with update access' => [
        ['access content', 'edit any page content'],
        TRUE,
        TRUE,
      ],
    ];
  }

  /**
   * Tests the operation, the route and the bulk action give the same result.
   *
   * @param string[] $permissions
   *   The user's permissions.
   * @param bool $owns_lock
   *   Whether the user holds the lock.
   * @param bool $expected
   *   Whether the user may break the lock.
   */
  #[DataProvider('providerBreakLockAccess')]
  public function testBreakLockAccess(array $permissions, bool $owns_lock, bool $expected): void {
    $user = $this->createUser($permissions);
    $lock_uid = (int) ($owns_lock ? $user->id() : $this->lockOwner->id());
    $this->assertTrue($this->container->get('content_lock')->locking($this->node, '*', $lock_uid, TRUE));
    $this->setCurrentUser($user);

    $operations = $this->container->get('entity_type.manager')
      ->getListBuilder('node')
      ->getOperations($this->node);
    $this->assertSame($expected, isset($operations['break_lock']), 'Break lock operation');

    $url = Url::fromRoute('content_lock.break_lock.node', [
      'entity' => $this->node->id(),
      'langcode' => 'und',
      'form_op' => '*',
    ]);
    $this->assertSame($expected, $url->access($user), 'Break lock route');

    $action = $this->container->get('plugin.manager.action')
      ->createInstance('entity:break_lock:node');
    $this->assertInstanceOf(TideBreakLock::class, $action);
    $this->assertSame($expected, $action->access($this->node, $user), 'Break lock bulk action');
  }

  /**
   * Tests the break lock route requires update access.
   */
  public function testBreakLockRouteRequirement(): void {
    $route = $this->container->get('router.route_provider')
      ->getRouteByName('content_lock.break_lock.node');
    $this->assertSame('entity.update', $route->getRequirement('_entity_access'));
  }

}
