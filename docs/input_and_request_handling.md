---
layout: default
title: "Input and Request Handling"
parent: "Forms"
nav_order: 3
---

# Input and Request Handling
## Table of contents
1. [Overview](#overview)
2. [Getting Input](#getting-input)
3. [Detecting Request Type](#detecting-request-type)
4. [CSRF Token Check](#csrf-check)
5. [Full Method Reference](#reference)
6. [See Also](#see-also)

<br>

## 1. Overview <a id="overview"></a>
The `Input` class is the main interface for retrieving user input in Chappy.php. It abstracts away access to `$_GET`, `$_POST`, and `$_REQUEST`.  The `get()` function encodes characters that have a special meaning in HTML, and the `raw()` function returns text as it was typed.

This class is automatically available in controllers as `$this->request`.

<br>

## 2. Getting Input <a id="getting-input"></a>
### A. Get a Single Input Value
You can assign individual fields from your form to a variable or a field within your model.
```php
$user->email = $this->request->get('email');
```

If the input field is an array (e.g., checkbox group), it will be recursively sanitized.

<br>

### B. Get All Input Values
This returns all values from the request, sanitized as an associative array.
```php
$data = $this->request->get();
```

<br>

### C. Assigning Input to a Model
You can directly assign all request inputs to a model instance:
```php
$user = new Users();
$user->assign($this->request->get(), Users::whiteList, Users::WHITELIST);
```

The second parameter lists the fields that may be assigned, so sensitive fields such as ACLs or account flags are never taken from the request.  The third parameter says whether the list is a whitelist or a blacklist.  Whitelists are recommended; see [Mass Assignment](models#best-practice).

<br>

### D. Getting Text as It Was Typed <a id="raw"></a>
`get()` changes `O'Brien & Co` to `O&#039;Brien &amp; Co`.  React displays these codes as text, and saving the form again encodes them a second time.  Use `raw()` when text is used with a React view:
```php
$name = $this->request->raw('name');
$contact->assign($this->request->raw(), Contacts::whiteList, Contacts::WHITELIST);
```

| When you use `raw()` | What to do |
|----------------------|------------|
| React view | Nothing.  React escapes text when it is displayed. |
| PHP view | Display it with `<?= e($contact->name) ?>`. |
| Text from TinyMCE in a PHP view | Display it with `<?= safeHtml($contact->notes) ?>`. |
| Text from TinyMCE in a React view | Use the `SafeHtml` component. |
| `FormHelper` functions | Nothing.  They escape values. |

> ⚠️ **Without `e()` or `safeHtml()`, a visitor could add a script to a PHP view.**  Check every view that displays a field before you change it to use `raw()`.

- Do not use `raw()` for passwords.  The login feature uses `get()`, so a password that contains a character such as `&` would no longer match.
- Do not use `raw()` for usernames either, for the same reason.

**Existing records:** Text that is already saved is still encoded.  When you change a field to use `raw()`, decode its existing values one time:
```php
foreach(Contacts::find() as $contact) {
    $contact->name = html_entity_decode($contact->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $contact->save();
}
```

If a value can still be encoded, use `e($contact->name, false)` so it isn't encoded a second time.

<br>

## 3. Detecting Request Type <a id="detecting-request-type"></a>
You can detect which HTTP method was used in the request using these methods:
```php
$this->request->isGet();    // true if GET request
$this->request->isPost();   // true if POST request
$this->request->isPut();    // true if PUT request
```

These checks rely on the REQUEST_METHOD server variable and are helpful when building APIs or advanced form workflows.

<br>

## 4. CSRF Token Check <a id="csrf-check"></a>
While CSRF tokens are handled by the `FormHelper` class, the `Input` class provides the means to check the validity of your token after form submit inside controller action functions:
```php
$this->request->csrfCheck();
```

If the token is invalid or missing, the user is redirected to the restricted token error page:
```bash
/restricted/badToken
```

<br>

## 5. Full Method Reference <a id="reference"></a>

| Method | Description |
|:------:|-------------|
| `get($key = null)` | Returns a single sanitized input value or all request inputs as an array |
| `raw($key = null)` | Returns input as it was typed.  See [Getting Text as It Was Typed](#raw) |
| `getRequestMethod()` | Returns the HTTP method in uppercase (e.g., `GET`, `POST`, `PUT`) |
| `isGet()` | Returns `true` if the request method is GET |
| `isPost()` | Returns `true` if the request method is POST |
| `isPut()` | Returns `true` if the request method is PUT |
| `csrfCheck()` | Validates the CSRF token and redirects if tampering is detected |

<br>

## 6. See Also <a id="see-also"></a>
- [FormHelper Class](forms)
- [CSRF Protection](csrf)
- [Controllers](controllers)