<?php

namespace Drupal\Tests\tide_webform\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\tide_webform\Hook\TideWebformHooks;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\WebformInterface;
use Drupal\webform\WebformSubmissionInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the field access of submissions created via JSON:API.
 *
 * @see \Drupal\tide_webform\Hook\TideWebformHooks::entityFieldAccess()
 */
#[Group('tide_webform')]
class WebformSubmissionJsonApiFieldAccessTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * Base fields of a submission that a submitter must never be able to set.
   */
  const RESTRICTED_FIELDS = [
    'serial',
    'token',
    'uri',
    'created',
    'completed',
    'changed',
    'in_draft',
    'current_page',
    'uid',
    'langcode',
    'entity_type',
    'entity_id',
    'locked',
    'sticky',
    'notes',
    'processed',
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'path',
    'path_alias',
    'field',
    'webform',
    'tide_webform',
  ];

  /**
   * A webform that only authenticated users can submit.
   *
   * @var \Drupal\webform\WebformInterface
   */
  protected WebformInterface $webform;

  /**
   * A user who can only create submissions.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $submitter;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('path_alias');
    $this->installSchema('webform', ['webform']);
    $this->installConfig('webform');
    $this->installEntitySchema('webform_submission');
    $this->installEntitySchema('user');

    // The first user is the super user, who bypasses all access checks.
    $this->createUser();
    $this->submitter = $this->createUser();

    $this->webform = Webform::create([
      'id' => 'tide_webform_test',
      'elements' => "comments:\n  '#type': textfield\n  '#title': Comments\n",
    ]);
    $access_rules = $this->webform->getAccessRules();
    $access_rules['create']['roles'] = ['authenticated'];
    $this->webform->setAccessRules($access_rules)->save();
  }

  /**
   * Tests the fields a submitter can set when creating via JSON:API.
   */
  public function testCreateViaJsonApi(): void {
    $this->setIsJsonApiRequest(TRUE);
    $webform_submission = $this->createSubmission();

    // Check that the allowed fields are exactly the ones the frontend submits.
    $this->assertSame(['data', 'remote_addr'], TideWebformHooks::JSONAPI_CREATE_FIELDS);
    foreach (TideWebformHooks::JSONAPI_CREATE_FIELDS as $field_name) {
      $this->assertTrue($this->canEdit($webform_submission, $field_name, $this->submitter), "A submitter can set $field_name when creating via JSON:API.");
    }

    // Check that all other base fields keep the access set by webform.
    foreach (static::RESTRICTED_FIELDS as $field_name) {
      $this->assertFalse($this->canEdit($webform_submission, $field_name, $this->submitter), "A submitter cannot set $field_name when creating via JSON:API.");
    }
  }

  /**
   * Tests that the fields cannot be set outside of a JSON:API request.
   */
  public function testCreateOutsideOfJsonApi(): void {
    $this->setIsJsonApiRequest(FALSE);
    $webform_submission = $this->createSubmission();

    foreach (TideWebformHooks::JSONAPI_CREATE_FIELDS as $field_name) {
      $this->assertFalse($this->canEdit($webform_submission, $field_name, $this->submitter), "A submitter cannot set $field_name outside of JSON:API.");
    }
  }

  /**
   * Tests that the fields of an existing submission cannot be changed.
   */
  public function testUpdateViaJsonApi(): void {
    $this->setIsJsonApiRequest(TRUE);
    $webform_submission = $this->createSubmission(['uid' => $this->submitter->id()]);
    $webform_submission->save();
    $this->assertFalse($webform_submission->isNew());

    foreach (TideWebformHooks::JSONAPI_CREATE_FIELDS as $field_name) {
      $this->assertFalse($this->canEdit($webform_submission, $field_name, $this->submitter), "A submitter cannot change $field_name of an existing submission.");
    }
  }

  /**
   * Tests that a user without the create access cannot set the fields.
   */
  public function testCreateWithoutCreateAccess(): void {
    $this->setIsJsonApiRequest(TRUE);
    $webform_submission = $this->createSubmission();
    // Anonymous users are not allowed to submit the webform.
    $anonymous = User::getAnonymousUser();

    foreach (TideWebformHooks::JSONAPI_CREATE_FIELDS as $field_name) {
      $this->assertFalse($this->canEdit($webform_submission, $field_name, $anonymous), "A user without the create access cannot set $field_name.");
    }
  }

  /**
   * Tests that users who can update any submission are not restricted.
   */
  public function testUpdateAnySubmission(): void {
    $this->setIsJsonApiRequest(FALSE);
    $staff = $this->createUser(['edit any webform submission']);
    $webform_submission = $this->createSubmission();
    $webform_submission->save();

    foreach (['data', 'remote_addr', 'notes', 'sticky'] as $field_name) {
      $this->assertTrue($this->canEdit($webform_submission, $field_name, $staff), "A user who can update any submission can change $field_name.");
    }
  }

  /**
   * Marks the current request as a JSON:API request or not.
   *
   * @param bool $is_jsonapi
   *   Whether the current request is a JSON:API request.
   */
  protected function setIsJsonApiRequest(bool $is_jsonapi): void {
    \Drupal::request()->attributes->set('_is_jsonapi', $is_jsonapi);
  }

  /**
   * Creates an unsaved submission of the test webform.
   *
   * @param array $values
   *   The values of the submission.
   *
   * @return \Drupal\webform\WebformSubmissionInterface
   *   The unsaved submission.
   */
  protected function createSubmission(array $values = []): WebformSubmissionInterface {
    return WebformSubmission::create($values + [
      'webform_id' => $this->webform->id(),
      'data' => ['comments' => 'Test'],
    ]);
  }

  /**
   * Checks whether a user can edit a field of a submission.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   The submission.
   * @param string $field_name
   *   The field name.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user.
   *
   * @return bool
   *   TRUE if the user can edit the field.
   */
  protected function canEdit(WebformSubmissionInterface $webform_submission, string $field_name, AccountInterface $account): bool {
    return $webform_submission->get($field_name)->access('edit', $account);
  }

}
