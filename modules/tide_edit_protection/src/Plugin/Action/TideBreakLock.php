<?php

namespace Drupal\tide_edit_protection\Plugin\Action;

use Drupal\content_lock\Plugin\Action\BreakLock;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Break lock action that applies the same access rules as the break lock form.
 *
 * Content lock's action only checks update access. This also requires the
 * "break content lock" permission or ownership of the lock, as the break lock
 * route does.
 *
 * @see \Drupal\tide_edit_protection\Hook\TideEditProtectionHooks::actionInfoAlter()
 */
class TideBreakLock extends BreakLock {

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE): AccessResultInterface|bool {
    /** @var \Drupal\Core\Entity\ContentEntityInterface $object */
    $account = $account ?? \Drupal::currentUser();
    $update = $object->access('update', $account, TRUE);

    $break = AccessResult::allowedIfHasPermission($account, 'break content lock');
    if (!$break->isAllowed() && $this->lockService->isLockedBy($object, '*', (int) $account->id())) {
      $break = AccessResult::allowed()->cachePerUser();
    }
    // The lock owner can change at any time.
    $break->setCacheMaxAge(0);

    $result = $update->andIf($break);
    return $return_as_object ? $result : $result->isAllowed();
  }

}
