# Grades.com Reviews for MediaWiki

Show your Google reviews and reviews from other sites on your MediaWiki site with a Grades.com review widget, added
with the `<gradeswidget />` tag. Reviews update on their own, so new reviews appear without editing your pages.

![Grades.com review carousel widget: Google review cards with star ratings and a 4.1 average from 260 reviews](https://raw.githubusercontent.com/smart-sites/grades-reviews-mediawiki/main/assets/screenshot.png)

## Layouts

Choose the design in Grades.com; the plugin shows whichever one you pick:

- Rating badge
- Review button
- Carousel
- Grid
- List with replies
- Spotlight quote
- Floating badge

See them all at [grades.com/widgets](https://www.grades.com/widgets).

## Requirements

- MediaWiki 1.39 or newer
- A Grades.com plan with Review Widgets (Starter and up)

## Installation

1. Download the latest release and unzip it into `extensions/GradesReviews`.
2. Add to `LocalSettings.php`:

   ```php
   wfLoadExtension( 'GradesReviews' );
   ```

3. Open Special:Version to check that the extension is listed.

## Setup

1. In Grades.com, open [Review Widgets](https://my.grades.com/review-widgets), choose a design and copy its code.
2. From that code, put the layout (`data-grades-widget`) and the widget key (`data-key`) in `LocalSettings.php`:

   ```php
   $wgGradesReviewsWidgetType = 'carousel';
   $wgGradesReviewsWidgetKey = 'YOUR_WIDGET_KEY';
   ```

   Or set `$wgGradesReviewsWidgetCode` to the whole code in place of the two.

3. Add `<gradeswidget />` to any wiki page.

## Tag

```
<gradeswidget />
<gradeswidget type="grid" />
<gradeswidget type="carousel" key="YOUR_WIDGET_KEY" theme="dark" />
```

With no attributes it shows the default widget. `type` is the layout (`layout` works too) and `key` is the widget key;
a tag that gives only one of the two takes the other from `LocalSettings.php`. Any other setting in the embed code can
be given the same way, without the `data-` prefix. `<grades-widget />` works as well.

The Grades.com loader is added to the page head once, however many widgets the page has.

## Tests

```
php tests/WidgetCodeTest.php
php tests/HooksTest.php
```

`HooksTest.php` checks the tag output with stand-ins for the MediaWiki parser.

## Privacy and security

Only the widget's settings (the `data-*` attributes of the widget element) are used from pasted code. Scripts, styles
and any other markup in the pasted code are never printed, and every value is escaped.

The page loads the Grades.com loader (`https://app.grades.com/embed/widget.js`), and the visitor's browser loads the
widget from app.grades.com. The loader sets no cookies.

No API key is needed. The key in the widget code is a publishable key that only reads public reviews.

## Support

- Integrations: [grades.com/integrations](https://www.grades.com/integrations)
- Help: support@grades.com
- Bugs: [GitHub issues](https://github.com/smart-sites/grades-reviews-mediawiki/issues)

## License

MIT; see `LICENSE`. The widget loaded from app.grades.com is part of the Grades.com service and is covered by the
[Grades.com Terms](https://www.grades.com/terms), not by this license.
