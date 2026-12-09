@tide
Feature: Vicmap Address Lookup webform element and allowed target field types
  In order to map Vicmap address attributes to supported webform fields
  As a site builder
  I want to add a Vicmap Address Lookup element and restrict mapped webform fields to text field, select, and textarea elements

  @api @javascript @test-1
  Scenario: Vicmap Address Lookup appears in element list and restricts mapped fields to allowed types
    Given I am logged in as a user with the "administrator" role
    And I am on "/admin/structure/webform/add"
    When I fill in "Title" with "Vicmap Address Test Form"
    And I press "Save"

    # 1. Add textfield (allowed)
    When I am on "/admin/structure/webform/manage/vicmap_address_test_form/element/add/textfield"
    And I fill in "Title" with "Suburb Text"
    And I press "Save"

    # 2. Add textarea (allowed)
    When I am on "/admin/structure/webform/manage/vicmap_address_test_form/element/add/textarea"
    And I fill in "Title" with "Notes Textarea"
    And I press "Save"

    # 3. Add email (disallowed)
    When I am on "/admin/structure/webform/manage/vicmap_address_test_form/element/add/email"
    And I fill in "Title" with "Contact Email"
    And I press "Save"

    # 4. Add hidden (disallowed)
    When I am on "/admin/structure/webform/manage/vicmap_address_test_form/element/add/hidden"
    And I fill in "Title" with "Hidden Meta"
    And I press "Save"

    # Verify Vicmap Address Lookup appears in modal and filters dropdown options
    When I am on "/admin/structure/webform/manage/vicmap_address_test_form"
    And I click on the element "#webform-ui-add-element"
    Then I should see "Vicmap Address Lookup"
    When I click "Vicmap Address Lookup"
    Then I should see "Vicmap Address Field Mapping"
    And the "select[data-drupal-selector='edit-properties-vicmap-mapping-mappings-container-mappings-table-0-source-field']" element should contain "Suburb Text (suburb_text)"
    And the "select[data-drupal-selector='edit-properties-vicmap-mapping-mappings-container-mappings-table-0-source-field']" element should contain "Notes Textarea (notes_textarea)"
    And the "select[data-drupal-selector='edit-properties-vicmap-mapping-mappings-container-mappings-table-0-source-field']" element should not contain "Contact Email (contact_email)"
    And the "select[data-drupal-selector='edit-properties-vicmap-mapping-mappings-container-mappings-table-0-source-field']" element should not contain "Hidden Meta (hidden_meta)"
