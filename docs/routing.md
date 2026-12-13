---
layout: default
title: "Routing"
nav_order: 22
---

# Routing
## Table of contents
1. [Overview](#overview)
2. [How It Works](#how-it-works)
3. [Default Conventions](#conventions)
4. [Fallbacks](#fallbacks)
5. [No Route File? Why?](#no-route)
6. [Pros and Cons](#pros-cons)
7. [Redirect](#redirect)

<br>

## 1. Overview <a id="overview"></a>
Routing System (Dynamic Routing)
Unlike many modern PHP frameworks that use a route definition file (e.g., routes/web.php), Chappy.php uses dynamic routing. This means routes are automatically resolved based on the URL structure and available controllers/methods—no manual route registration required.

<br>

## 2. How It Works <a id="how-it-works"></a>
The Router class parses incoming requests and maps them directly to controller methods using the URL pattern:

```swift
/controller/method/optional/params
```

```perl
For example:
| URL                    | Resolved Method                          |
|------------------------|-------------------------------------------|
| `/home/index`          | `HomeController::index()`                |
| `/user/profile/42`     | `UserController::profile(42)`            |
| `/auth/login`          | `AuthController::login()`                |

```

If the URL is `/`, it defaults to:
```php
HomeController::index()
```

<br>

## 3. Default Conventions <a id="conventions"></a>
- Controller classes must be located in `app/Controllers/`.
- Controller names should end with` Controller` (e.g., `UserController`).
- Method names in controllers map 1:1 with URL segments.
- Additional URL segments are passed as arguments to the controller method.

> ⚠️ **Don't name a controller after a folder in your project root.**  Routing only happens when the web server passes the request to `index.php`.  If the URL matches a real file or directory, the server serves it directly and the router never runs.  For example, a `DatabaseController` would break at `/database/migrations`, because `database/migrations/` is a real directory.  On Apache, the starter's `.htaccess` also skips routing for any URL that begins with `config`, `public`, `vendor`, `core`, `src`, `database`, `resources`, `storage`, `tests`, or `node_modules`.  Avoid controller names that match those folders or any other folder in your project root.

<br>

## 4. Fallbacks <a id="fallbacks"></a>
If a controller does not exist the user is redirected to a view indicating the issue.  When an action does not exist then whoops displays an error indicating the function does not exist in the controller.

<br>

## 5. No Route File? Why? <a id="no-route"></a>
Chappy.php uses dynamic routing to keep your application lightweight, fast, and convention-driven, eliminating the need to register every route manually.

- This pattern is ideal for:
- Small to medium-sized applications
- Developers who prefer convention over configuration
- Rapid prototyping and reduced boilerplate

<br>

## 6. Pros and Cons <a id="pros-cons"></a>
**Pros**
- No route files to maintain
- Easy to follow MVC conventions
- Clear structure: URL = Controller → Method

<br>

**Considerations**
- You can’t assign route names or middleware per route (yet)
- Custom route aliases or regex pattern matching aren't supported out of the box
- You should avoid duplicate method names across controllers that could cause confusion

<br>

## 7. Redirect <a id="redirect"></a>
This function comes with a static redirect function that can be called in two different ways.
- `Router::redirect('admindashboard.details', [$user->id])` - Directly calls static function
- `redirect('admindashboard.details', [$user->id])` - Shorthand publicly available global function