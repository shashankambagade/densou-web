# Language Switcher Setup Guide

## Problem
The language switcher wasn't working because WPML doesn't expose translations in the default WordPress REST API.

## Solution
I've implemented a multi-layered approach that tries several methods to find translations:

1. **Custom WordPress Endpoint** (Recommended - Most Reliable)
2. **WPML Translations in Page Object** (If available)
3. **Fallback to Same Slug** (Last resort)

## Step 1: Add WordPress Custom Endpoint

You need to add the WordPress PHP code to your WordPress site. The file `wordpress-translations-endpoint.php` contains the code you need.

### Option A: Add to functions.php
1. Go to your WordPress admin
2. Navigate to **Appearance → Theme Editor**
3. Open `functions.php`
4. Add the code from `wordpress-translations-endpoint.php` at the end

### Option B: Create a Custom Plugin (Recommended)
1. Create a new file: `wp-content/plugins/wpml-translations-api/wpml-translations-api.php`
2. Copy the code from `wordpress-translations-endpoint.php`
3. Add plugin header at the top:
```php
<?php
/**
 * Plugin Name: WPML Translations REST API
 * Description: Adds custom REST API endpoints for WPML translations
 * Version: 1.0
 */
```
4. Activate the plugin in WordPress admin

## Step 2: Test the Endpoint

After adding the code, test if the endpoint works:

### Test Translation by Slug:
```
https://gomowebb.com/densou/wp-json/myroutes/v1/translation-by-slug?slug=contact&lang=en&target_lang=da
```

Expected response:
```json
{
  "id": 456,
  "slug": "kontakt",
  "title": "Kontakt",
  "lang": "da"
}
```

### Test Translations by Page ID:
```
https://gomowebb.com/densou/wp-json/myroutes/v1/translations/123?lang=en
```

Expected response:
```json
{
  "en": {
    "id": 123,
    "slug": "contact",
    "title": "Contact",
    "lang": "en"
  },
  "da": {
    "id": 456,
    "slug": "kontakt",
    "title": "Kontakt",
    "lang": "da"
  }
}
```

## Step 3: Test the Language Switcher

1. Start your Next.js dev server: `npm run dev`
2. Navigate to: `http://localhost:3000/en/contact`
3. Open browser console (F12)
4. Look for debug messages:
   - `✅ [Header Debug] Direct translation found via endpoint: da/kontakt` (Success!)
   - Or other debug messages showing what's happening

5. Click the language switcher (DA button)
6. It should navigate to: `http://localhost:3000/da/kontakt`

## Debugging

The code includes extensive console logging. Check your browser console for:

- `🔍 [Header Debug]` - Debug information
- `✅` - Success messages
- `⚠️` - Warnings (these are usually fine, just fallbacks)
- `❌` - Errors (these need attention)

### Common Issues:

1. **"Direct translation endpoint not available"**
   - The WordPress endpoint isn't set up yet
   - Add the PHP code from `wordpress-translations-endpoint.php`

2. **"No translation found"**
   - The page might not have a translation in WPML
   - Check WordPress admin → Pages → Make sure "contact" has a Danish translation "kontakt"

3. **"Page not found"**
   - The slug might be different
   - Check the actual slug in WordPress

## How It Works

The language switcher tries these methods in order:

1. **Direct Translation Endpoint** (`/myroutes/v1/translation-by-slug`)
   - Most efficient - directly gets the translated slug
   - Requires the WordPress PHP code

2. **Translations by Page ID** (`/myroutes/v1/translations/{id}`)
   - Gets all translations for a page
   - Requires the WordPress PHP code

3. **Page Object Translations**
   - Extracts translations from the page object if WPML exposes them
   - Works if WPML REST API plugin is installed

4. **Fallback: Same Slug**
   - Tries to find a page with the same slug in the alternate language
   - Only works if slugs are the same across languages

## Files Modified

- `src/components/major/Header.jsx` - Added translation lookup logic
- `src/lib/wp.js` - Added helper functions for translations
- `wordpress-translations-endpoint.php` - WordPress PHP code (NEW - needs to be added to WordPress)

## Next Steps

1. ✅ Add the WordPress PHP code to your WordPress site
2. ✅ Test the endpoints in browser/Postman
3. ✅ Test the language switcher in Next.js
4. ✅ Check browser console for any errors
5. ✅ Remove debug console.logs if everything works (optional)



