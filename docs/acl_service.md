---
layout: default
title: "ACLService"
parent: "Services"
nav_order: 1
---

# ACLService
## Table of contents
1. [Overview](#overview)
2. [Public Methods](#public-methods)
3. [Notes](#notes)

<br>

## 1. Overview <a id="overview"></a>
The `ACLService` class provides a collection of static methods for managing Access Control Lists (ACLs) associated with users. ACLs define role-based permissions and are stored as a JSON-encoded array in each user's `acl` field.

This service helps enforce permission rules across the application while maintaining clean separation from controller logic.

<br>

**Setup**
```php
use Core\Services\AclService;
```

<br>

**Common Use Cases**
- Assign or remove ACLs from users
- Determine which ACLs are in use
- Prevent deletion of ACLs assigned to users
- Set default ACLs at registration

<br>

## 2. Public Methods <a id="public-methods"></a>
### A. `aclsForUser()`

Returns an array containing access control list information.  When the $acl instance variable is empty an empty array is returned.

Parameter:
- `User $user` - The user whose ACLs we want to use.

Return:
- `array` - The array containing access control list information.

```php
$acls = ACLService::aclsForUser($user);
```
<br>

### B. `aclToArray()`
Ensures that we are always dealing with an array of ACLs.

Parameter:
- `mixed $acls` - An array or any type that we want to add to an array.

Returns:
- `array` - An array of acls.

```php
$normalized = ACLService::aclToArray(['Admin', 'Manager']);
```

<br>

### C. `addAcl()`
Add ACL to user's acl field as an element of an array.

Parameters:
- `int $user_id` - The id of the user whose acl field we want to modify.
- `string $acl` - The name of the new ACL.

Returns:
- `bool` - True or false depending on success of operation.

```php
ACLService::addAcl(3, 'Manager');
```

<br>

### D. `removeAcl()`
Removes ACL from user's acl field array.

Parameters:
- `int $user_id` - The id of the user whose acl field we want to modify.
- `string $acl` - The name of the ACL to be removed.

Returns:
- `bool` - True if  user is found, otherwise we  return false.

```php
ACLService::removeAcl(3, 'Viewer');
```

<br>

### E. `checkACL()`

Redirects with a flash message if:
- The ACL does not exist, or
- The ACL is already assigned to users and cannot be modified.

Parameter:
- ACL $acl The ACL to verify.

```php
ACLService::checkACL($acl);
```

<br>

### F. `deleteIfAllowed()`

Deletes an ACL only if it is not assigned to any users.

Parameter:
- `int $id` - The id for the ACL.

Returns:
- `bool` - True if deleted, otherwise false.
```php
ACLService::deleteIfAllowed($aclId);
```

<br>

### G. `manageAcls()`

Adds or removes ACLs from a user based on the differences between the new ACLs and existing ACLs.

Used internally by `updateUserACLs()`.

Parameters:
- `array $acls` - ACLs stored in acl table.
- `User $user` - The user we want to modify. 
- `array $newAcls` - The new ACLs for the user.
- `array $userAcls` - The user's existing ACLs.

<br>

### H. `updateUserACLs()`

Central method for updating a user's ACLs. Compares current ACLs with selected ones and saves the result.

Parameters:
- `User $user` - The user whose ACLs we want to update.
- `array $userAcls` - Existing user's ACLs.
- `array $acls` - All available ACLs.
- `array|null $postAcls` - ACLs from post that are selected.

```php
ACLService::updateUserACLs($user, $existing, $all, $posted);
```

<br>

### I. `setAclAtRegistration()`

Returns the default ACL value for a new user:
- The value of `first_user_acls` in `config/auth.php` if no users exist yet
- "" (blank string) otherwise

Returns:
- `string` - The value of the ACL we are setting upon registration of a user.

```php
ACLService::saveACL($acl, $request);
```

<br>

### J. `saveACL()`

Assigns data to an ACL and saves it, using a blacklist if the ACL already exists.

Parameters:
- `ACL $acl` - The ACL to be Saves
- `Input $request` - The request.

Returns:
- `bool` - True if update is successful, otherwise false.

```php
ACLService::saveACL($acl, $request);
```

<br>

### K. `usedACLs()`
Returns array of used ACLs.

Returns:
- `array $usedACLs` - An array of used ACLs.

```php
$used = ACLService::usedACLs();
```

<br>

### L. `unUsedACLs(): array`
Returns array of unused ACLs.

Returns:
- `array $unUsedAcls` - An array of unused ACLs.
```php
$unused = ACLService::unUsedACLs();
```

<br>

## 3. Notes <a id="notes"></a>
- User ACLs are stored as JSON in the acl column of the users table.
- The service ensures consistent encoding and decoding of ACL data.
- Methods like checkACL() and deleteIfAllowed() are designed for use in admin-facing ACL management interfaces.
- This service should be used instead of direct access to $user->acl.