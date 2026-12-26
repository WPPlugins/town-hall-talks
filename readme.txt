=== Town Hall Talks ===
Contributors: townhalltalks
Tags: comments, discussion, community, engagement, commenting
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A free comment section for every page. Readers comment and vote without an account, and the community keeps it clean.

== Description ==

Town Hall Talks adds a comment section to every page of your site. It sits in a small button at the corner of the page and opens into a full discussion panel.

* Readers comment, reply and vote without signing up.
* Community moderation: readers can vote a bad comment off the page, so you don't have to watch it all day.
* Reply as the site owner with an Official badge.
* See which pages people talk about most in your dashboard.
* Optional: turn off anonymous comments, so readers sign in with Google before they comment.
* Match the widget to your site's colour, or pick your own.
* Works on phones as well as on desktop.

Town Hall Talks is free. Activating the plugin does not load anything or contact any server. The comment section stays off until you turn it on under Settings > Town Hall Talks, either with the "Connect to Town Hall Talks" button (log in or create a free account on townhalltalks.app) or with the "Show the comment section" checkbox.

== External services ==

This plugin is a front end for the Town Hall Talks comment service, run by Town Hall Talks (https://townhalltalks.app). The comment widget does not work without it.

Nothing is loaded and nothing is sent until you turn comments on under Settings > Town Hall Talks. After that:

* On every public page of your site, the plugin adds the script https://townhalltalks.app/plugin.js, which loads the comment widget from townhalltalks.app. Nothing is loaded in the WordPress admin.
* The widget talks to the Town Hall Talks API (hosted on Supabase, at mhbjuetwhbkvygvetapm.supabase.co) to show and save comments.

What is sent:

* When a page loads: the page address, so the widget can show that page's comments and comment count.
* When a reader opens the widget: the page address and a random visitor ID kept in the reader's browser, so you can see how many readers open it.
* When a reader comments, votes or reports a comment: the text or vote, the page address and the random visitor ID. Comments are public on that page.
* If you turn on "Disable anonymous comments": readers sign in with Google, and their Google name and email address are sent to Town Hall Talks.
* When you click "Connect to Town Hall Talks": your site's address and a one-time code are sent to townhalltalks.app, where you log in or sign up. Your site key is then saved in your WordPress settings and added to the widget's script tag.

Town Hall Talks terms of use: https://townhalltalks.app/terms
Town Hall Talks privacy policy: https://townhalltalks.app/privacy

Comment moderation uses the OpenAI moderation API on the Town Hall Talks server to flag abusive text. OpenAI terms: https://openai.com/policies/terms-of-use, privacy policy: https://openai.com/policies/privacy-policy

== Installation ==

1. In your WordPress admin, go to Plugins > Add New Plugin and search for "Town Hall Talks".
2. Click Install Now, then Activate.
3. Go to Settings > Town Hall Talks and click "Connect to Town Hall Talks". Log in or create a free account, and you come straight back, connected. This turns the comment section on.
4. Optional: pick the widget colour on the same page and click Save Changes.

== Frequently Asked Questions ==

= Does it cost anything? =

No. Town Hall Talks is free.

= Do my readers need an account? =

No. Readers can comment and vote straight away. If you turn off anonymous comments in your dashboard, readers sign in with Google once before they comment.

= Do I need an account? =

Only to reply as the owner, hide comments and see your stats. You can also turn comments on without an account: tick "Show the Town Hall Talks comment section on my public pages" under Settings > Town Hall Talks.

= How are bad comments removed? =

Readers moderate together: enough votes against a comment take it off the page. Abusive text is also flagged automatically, and you can hide any comment from your dashboard.

= Can I change the widget colour? =

Yes. By default the widget is Town Hall Talks navy. Under Settings > Town Hall Talks you can match your site's colour or choose any colour.

= Does it replace the WordPress comment form? =

No. It adds its own comment section. You can turn off WordPress comments under Settings > Discussion if you only want one.

== Screenshots ==

1. The comment panel on a page.
2. The widget on a phone.
3. Settings > Town Hall Talks: connect your site and pick a colour.

== Changelog ==

= 1.5.0 =
* Comments are off after activation. Nothing loads from townhalltalks.app until you turn them on, with the Connect button or the new checkbox. Sites that were already connected keep their comments.
* The Connect return is protected by a WordPress nonce as well as the one-time code.

= 1.4.0 =
* Ready for the WordPress.org plugin directory: longer, unique code prefix (your settings are carried over automatically), the "connect" reminder shows only on the Plugins screen and can be dismissed, and the settings page links to the privacy policy and terms.

= 1.3.1 =
* Settings page explains the new "Disable anonymous comments" option, with a link to change it in your dashboard.

= 1.3.0 =
* One-click "Connect to Town Hall Talks" button: log in or sign up, then come back connected. No copying or pasting.
* The settings page shows whether the site is connected, with a link to the dashboard.

= 1.2.2 =
* The widget is Town Hall Talks navy by default. "Match my site" is now an option and uses a deeper shade of your theme colour so text stays readable.

= 1.2.1 =
* The site key field also accepts the whole install line, and warns instead of silently clearing a key it can't read.
* Reminder on the Plugins and Dashboard screens until a site key is added.
* Clears common page caches when settings change, so "Check my site" sees the new key straight away.
* Default colour renamed to Town Hall Talks navy.

= 1.2.0 =
* Site key setting, so WordPress sites can connect to an owner account without editing code.

= 1.1.0 =
* Widget colour: match your site automatically, use Town Hall Talks blue, or pick your own colour.
* Removed the empty sponsored placeholders from the widget.

== Upgrade Notice ==

= 1.5.0 =
Comments stay on for sites that were already connected. New installs start with comments off.

= 1.4.0 =
Settings are carried over automatically. The connect reminder can now be dismissed.
