---
layout: default
title: "React Utils and Hooks"
parent: "React.js"
nav_order: 4
---

# React Utils and Hooks
## Table of contents
1. [Overview](#overview)
2. [asset](#asset)
3. [documentTitle](#document-title)
4. [env](#env)
5. [profileImg](#profile-img)
6. [redirect](#redirect)
7. [route](#route)

<br>

## 1. Overview <a id="overview"></a>
This framework supports the following utilities:
- api - Perform RESTful API operations.  More details in the api page.
- asset - Similar to php asset helper.  Used for rendering images from local storage and S3 buckets.
- documentTitle - Sets title for document.
- route - Similar to php route function.  Pass name of controller/action along with any props.

Make your own JavaScript utility file:
```bash
php console react:util <util_name>
```

The file gets created at `resources\js\utils\`.

Hooks are another type of support file.  Create your own custom hooks by running the following command:
```bash
php console react:hook <hook-name>
```

New hooks are created at `resources\js\hooks\`.  All hooks start with use but you don't have to add `use` when generating a new one.

<br>

## 2. `asset()` <a id="asset"></a>
Used to retrieve assets from the project or S3 bucket.  Unless the `local` parameter is set to `true` it will use S3 bucket specified in `.env` file.

Parameters:
- `path` - Path to the asset
- `local` - Reference path withing project directory structure.  Default value is false.

Example using local:
```jsx
<img className="w-50" src={asset("public/logo.png", true)} alt="Framework Logo" />
```

This retrieves the project logo from the public directory.

Example with S3 bucket:
```jsx
<img src={asset(profileImage.url)}
    className="img-thumbnail mx-auto my-5 d-block w-50 rounded border border-primary shadow-lg"
    loading="lazy"
/>
```

Uses `S3_BUCKET` as host.  By default this variable is set to `APP_DOMAIN`.

<br>

## 3. `documentTitle()` <a id="document-title"></a>
Sets the document title for current page.

Setup:
```jsx
import documentTitle from "@chappy/utils/documentTitle"
```

Usage:
```jsx
function Edit({user, errors, profileImages}) {
    documentTitle(`Edit Details for ${user.username}`);

    return (
        <>
        ...
        </>
    )
}
```

<br>

## 4. `env()` <a id="env"></a>
Retrieves available env variables.

The supported variables are as follows:
- `VITE_APP_DOMAIN`
- `VITE_S3_BUCKET`
- `VITE_PW_LOWER_CHAR`
- `VITE_PW_UPPER_CHAR`
- `VITE_PW_NUM_CHAR`
- `VITE_PW_SPECIAL_CHAR`
- `VITE_PW_MIN_LENGTH`
- `VITE_PW_MAX_LENGTH`
- `VITE_SET_PW_MIN_LENGTH`
- `VITE_SET_PW_MAX_LENGTH`
- `VITE_STORAGE_PREFIX`
- `VITE_PROFILE_IMAGE_DIRECTORY`

Parameters:
- `key` - Environment variable key.
- `fallback` - The default value to return if the key is not found.

Returns:
- The value of the environment variable or the default value.

<br>

## 5. `profileImg()` <a id="profile-img"></a>
Retrieves publicly available profile image. 

Parameter:
-  `path` The path to the profile image.

Returns:
- The full path to the profile image.

<br>

## 6. `redirect()` <a id="redirect"></a>
Redirects users to a page when API requests are used.  PHP redirect will not work in these cases.

Parameter:
- `string path` - The path to be redirected to.

<br>

## 7. `route()` <a id="route"></a>
Redirects a user to a view using dot notation.

Parameters:
- `path` - The path using dot notation (`controller_name.action_name`)
- `params` - Any parameters you want to pass to controller's action as an array

Example:
```jsx
<a href={route('profile.edit', [user.id])} className="btn btn-info btn-sm mx-2 mb-3">
    <i className="fa fa-edit"></i> Edit User Profile
</a>
```