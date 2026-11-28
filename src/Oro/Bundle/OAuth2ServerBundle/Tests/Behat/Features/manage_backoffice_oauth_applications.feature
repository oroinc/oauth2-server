@regression

Feature: Manage Backoffice OAuth Applications
  In order to use OAuth authorization
  As an Administrator
  I need to be able to manage backoffice OAuth applications with different grant types

  Scenario: Feature Background
    Given the administrator is a Service Account
    And I load OAuth notifications fixture
    And I enable API
    And I login as administrator


  Scenario: Client Credentials owner selector shows only Service Accounts
    When I go to System/User Management/OAuth Applications
    And I click "Create OAuth Application"
    And I fill form with:
      | Grant Type | Client Credentials |
    Then I should see the following options for "User" select pre-filled with "John":
      | John Doe - admin@example.com (admin) |
    And I should not see the following options for "User" select pre-filled with "Regular":
      | Regular OAuth |
    When I open select entity popup for field "User"
    And I set filter First Name as is equal to "John"
    Then I should see "John" in grid
    When I set filter First Name as is equal to "Regular"
    Then there are no records in grid
    And I close ui dialog
    And I click "Cancel"

  Scenario: Applications grid
    When I go to System/User Management/OAuth Applications
    Then I should see following records in grid:
      | test_app |

  Scenario: Create Client Credentials grant OAuth application
    When I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Client App         |
      | Grant Type       | Client Credentials |
      | User             | John Doe           |
    And I click "Save and Close"
    Then I should see "OAuth application has been created." flash message
    And I should see "Please copy Client Secret and save it somewhere safe. For security reasons, we cannot show it to you again."
    And I should see "Client ID"
    And I should see "Client Secret"
    And I should see "Temporary access token (the token will expire in 60 minutes)"

  Scenario: View OAuth application
    When I click "View"
    Then I should see OAuth Application with:
      | Application Name | Client App         |
      | Supported APIs   | All                |
      | Grant Type       | Client Credentials |
      | User             | John Doe           |
    And I should not see "Redirect URLs"
    And I should not see "Confidential Client"
    And I should not see "Skip User Consent"
    And I should not see "Enable Logout"
    And I should not see "Post-Logout URLs"

  Scenario: Delete OAuth application from view page
    When I click "Delete"
    Then I should see "Delete Confirmation"
    And I should see "Are you sure you want to delete this OAuth Application?"
    When I click "Yes, Delete"
    Then I should see "OAuth Application deleted" flash message
    And I should see "Test OAuth Application" in grid with following data:
      | Application Name | Test OAuth Application |
      | Supported APIs   | All                    |
      | Grant Type       | Client Credentials     |
      | Active           | Yes                    |

  Scenario: Create Client Credentials grant OAuth application for specific APIs
    When I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Client App (API)   |
      | Grant Type       | Client Credentials |
      | User             | John Doe           |
    And I uncheck "Support all APIs"
    And I check "Back-Office API"
    And I click "Save and Close"
    Then I should see "OAuth application has been created." flash message
    And I should see "Please copy Client Secret and save it somewhere safe. For security reasons, we cannot show it to you again."
    And I should see "Client ID"
    And I should see "Client Secret"
    And I should see "Temporary access token (the token will expire in 60 minutes)"

  Scenario: View OAuth application for specific APIs
    When I click "View"
    Then I should see OAuth Application with:
      | Application Name | Client App (API)   |
      | Supported APIs   | Back-Office API    |
      | Grant Type       | Client Credentials |
      | User             | John Doe           |
    And I should not see "Redirect URLs"
    And I should not see "Confidential Client"
    And I should not see "Skip User Consent"
    And I should not see "Enable Logout"
    And I should not see "Post-Logout URLs"

  Scenario: View grid for OAuth application for specific APIs
    When I go to System/User Management/OAuth Applications
    Then I should see "Client App (API)" in grid with following data:
      | Application Name | Client App (API)   |
      | Supported APIs   | Back-Office API    |
      | Grant Type       | Client Credentials |
      | Active           | Yes                |

  Scenario: Delete OAuth application from grid
    When I click delete "Client App (API)" in grid
    Then I should see "Delete Confirmation"
    And I should see "Are you sure you want to delete the application?"
    When I click "Yes"
    Then I should see "Deleted successfully" flash message
    And I should see "Test OAuth Application" in grid with following data:
      | Application Name | Test OAuth Application |
      | Supported APIs   | All                    |
      | Grant Type       | Client Credentials     |
      | Active           | Yes                    |

  Scenario: New OAuth application name validation
    When I go to System/User Management/OAuth Applications
    And I click "Create OAuth Application"
    And I fill form with:
      | Grant Type | Client Credentials |
      | User       | John Doe           |
    And click "Save"
    Then I should see validation errors:
      | Application Name | This value should not be blank. |
    Then I click "Cancel"

  Scenario: New OAuth application user validation for Client Credentials grant
    When I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Test App           |
      | Grant Type       | Client Credentials |
    And click "Save"
    Then I should see validation errors:
      | User | This value should not be blank. |
    Then I click "Cancel"

  Scenario: Create Password grant OAuth application
    When I go to System/User Management/OAuth Applications
    And I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Client App |
      | Grant Type       | Password   |
    And I should not see "User*"
    And I should not see "Redirect URLs"
    And I should not see "Confidential Client"
    And I should not see "Skip User Consent"
    And I should not see "Enable Logout"
    And I should not see "Post-Logout URLs"
    And I click "Save and Close"
    Then I should see "OAuth application has been created." flash message
    And I should see "Please copy Client Secret and save it somewhere safe. For security reasons, we cannot show it to you again."
    And I should see "Client ID"
    And I should see "Client Secret"
    And I should not see "Temporary access token"

  Scenario: Edit Password grant OAuth application
    When I click "Edit"
    Then I should not see "User*"
    And I should not see "Redirect URLs"
    And I should not see "Confidential Client"
    And I should not see "Skip User Consent"
    And I should not see "Enable Logout"
    And I should not see "Post-Logout URLs"
    And I should see "Client ID"
    When I fill form with:
      | Application Name | Client App edited |
    And click "Save and Close"
    Then I should see "OAuth application has been updated." flash message
    And I should see OAuth Application with:
      | Application Name | Client App edited |
      | Grant Type       | Password          |

  Scenario: Deactivate OAuth application
    When I go to System/User Management/OAuth Applications
    And I click "Deactivate" on row "Client App edited" in grid
    Then I should see "Are you sure you want to deactivate the application?"
    When I click "Yes, do it"
    Then I should see "Deactivated successfully" flash message
    And I should see "Client App edited" in grid with following data:
      | Active | No |

  Scenario: Activate OAuth application
    When I click "Activate" on row "Client App edited" in grid
    Then I should see "Activated successfully" flash message
    And I should see "Client App edited" in grid with following data:
      | Active | Yes |

  Scenario: Delete OAuth application
    When I click "Delete" on row "Client App edited" in grid
    Then I should see "Are you sure you want to delete the application?"
    When I click "Yes"
    Then I should see "Deleted successfully" flash message
    And I should see following grid containing rows:
      | Application Name           | Active |
      | Test OAuth Application     | Yes    |

  Scenario: New Auth Code grant OAuth application Redirect URLs validation
    When I go to System/User Management/OAuth Applications
    And I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Auth Code App      |
      | Grant Type       | Authorization Code |
    And click "Save"
    Then I should see "At least one redirect URL should be specified."
    Then I click "Cancel"

  Scenario: Create Auth Code grant OAuth application
    When I go to System/User Management/OAuth Applications
    And I click "Create OAuth Application"
    And I fill form with:
      | Application Name | Auth Code App                           |
      | Grant Type       | Authorization Code                      |
      | Redirect URLs    | [https://test.com, https://another.com] |
    And I should not see "User*"
    And I should see "Confidential Client"
    And I should see "Skip User Consent"
    And I should see "Enable Logout"
    And I should see "Post-Logout URLs"
    And I click "Save and Close"
    Then I should see "OAuth application has been created." flash message
    And I should see "Please copy Client Secret and save it somewhere safe. For security reasons, we cannot show it to you again."
    And I should see "Client ID"
    And I should see "Client Secret"
    And I should not see "Temporary access token"

  Scenario: Edit Auth Code grant OAuth application
    When I click "Edit"
    Then I should not see "User*"
    And I should see "Client ID"
    When I fill form with:
      | Application Name | Auth Code App edited |
    And I uncheck "Confidential Client"
    And I check "Skip User Consent"
    And I check "Enable Logout"
    And I save form
    Then I should see "At least one post-logout URL should be specified when logout is enabled."
    When I fill form with:
      | Post-Logout URLs | [https://test.com/logged-out] |
    And I save and close form
    Then I should see "OAuth application has been updated." flash message
    And I should see OAuth Application with:
      | Application Name    | Auth Code App edited |
      | Grant Type          | Authorization Code   |
      | Confidential Client | No                   |
      | Skip User Consent   | Yes                  |
      | Enable Logout       | Yes                  |
    And I should see "https://test.com/logged-out"
    And I should see "https://another.com"
