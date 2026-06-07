=== Motion YouTube Slider ===
Contributors: khmahfuzhasan
Tags: elementor, youtube, playlist, video, slider
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Elementor YouTube playlist widget with manual/API sources, sliders, lightbox playback, channel header, caching, and style controls.

== Description ==

Motion YouTube Slider adds a configurable Elementor widget for presenting YouTube videos from manual entries, channel uploads, or playlists. It supports scrollable and slider playlist styles, custom headers, action buttons, lightbox playback, YouTube privacy mode, SEO schema, search, skin presets, and detailed styling controls.

== Setup ==

= Manual Videos =
1. Add the widget to an Elementor page.
2. Set Source to Manual.
3. Add videos in Manual Videos.
4. Paste a YouTube URL or video ID for each item.
5. Optional: enable Auto-fill Empty Manual Fields to pull public oEmbed title, publisher, publisher URL, and thumbnail.

= Channel Content API =
1. Add the widget to an Elementor page.
2. Enter your YouTube API key in the widget Source controls.
3. Set Source to Channel Content.
4. Enter a channel ID starting with UC, or a youtube.com/channel/UC... URL.
5. Choose whether to show regular videos, Shorts, or both.

= Playlist API =
1. Add the widget to an Elementor page.
2. Enter your YouTube API key in the widget Source controls.
3. Set Source to Playlist.
4. Enter the Channel ID and click Load Playlists.
5. Select one or more playlists, or paste one playlist ID per line in Selected Playlist IDs.
6. Set Maximum Videos to Load. Multiple playlists are combined evenly; unused slots are redistributed.
7. Click Update Data after changing source settings to clear cache and refresh the preview.

== Layouts ==

= Scrollable Playlist =
Scrollable shows the main player and playlist panel side by side on desktop. On tablet and mobile, the playlist stacks below the player.

= Slider Playlist =
Slider shows the main player full width, with playlist items below. Use Visible Playlist Items controls for desktop, tablet, and mobile counts.

= Slide Styles =
Horizontal uses compact side-by-side thumbnail and text cards. Vertical places the thumbnail above the text and shows the video number over the thumbnail.

== Playback ==

Inline Player plays inside the main player area. Lightbox opens videos in a modal. YouTube New Tab sends visitors directly to the current YouTube video.

Play Next When Video Ends uses the YouTube iframe API and works with inline autoplay playback.

== Header and Links ==

The header can show logo, title, total videos, subscribers, and views. Manual sources can use custom header fields. API sources pull available channel data.

If See All Playlists URL is empty, the widget uses a default destination:
* Playlist source: current YouTube playlist URL.
* Channel source: current channel URL.
* Manual source: header link, then first video publisher URL.

== Search ==

Enable Show Playlist Search to add a frontend search field. The search filters by video title, publisher, and meta text, and announces when no matching videos are found.

== Skin Presets ==

The Skin control adds production-ready visual layers for dark, light, course, real estate, carded, and creator-style layouts. Skin CSS is organized with variables so each skin can be redesigned from one palette block. Style tab controls can still override individual colors, spacing, borders, and typography.

== Editor Performance ==

Elementor editor preview uses cached or backup YouTube data for API sources and skips live API requests while editing. This keeps the editor responsive and avoids repeated quota usage during frequent Elementor re-renders. Visit the frontend once after configuring an API source to warm the cache.

== Screenshots ==

1. Scrollable desktop layout.
2. Slider desktop layout.
3. Mobile stacked layout.
4. Lightbox playback.
5. Search state.

== Third-party services ==

This plugin can connect to YouTube and Google services when YouTube API or playback features are used.

YouTube Data API:
* Used to fetch public channel, playlist, video, statistics, and thumbnail data.
* Sends the configured YouTube API key, channel ID, playlist ID, video IDs, and request parameters to Google APIs.
* Service terms: https://developers.google.com/youtube/terms/api-services-terms-of-service
* Privacy policy: https://policies.google.com/privacy

YouTube oEmbed:
* Used only when manual video auto-fill is enabled.
* Sends the configured YouTube video URL to YouTube oEmbed.
* Terms: https://www.youtube.com/t/terms
* Privacy policy: https://policies.google.com/privacy

YouTube iframe player:
* Used for inline and lightbox playback.
* Loads YouTube or YouTube no-cookie iframe resources in the visitor browser.
* Terms: https://www.youtube.com/t/terms
* Privacy policy: https://policies.google.com/privacy

Share links:
* The share popup can open third-party share URLs for services such as WhatsApp, Facebook, X, Reddit, Pinterest, LinkedIn, Tumblr, Telegram, and email.
* These links include the current YouTube video URL and, when supported by the service, the video title.

== Changelog ==

= 1.10.0 =
* Added channel playlist fetching in the Elementor editor with multi-playlist selection.
* Added combined multi-playlist loading with fair max-video distribution and duplicate video removal.
* Replaced live editor API fetching with an explicit Update Data action for cleaner cache refreshes.
* Polished Elementor Style controls with additional border, shadow, typography, radius, and spacing controls across layout, header, player, action buttons, subscribe button, playlist panel, playlist item text, and navigation.
* Improved Header style control ordering for logo-related options.

= 1.9.8 =
* Reduced Elementor editor console noise by omitting optional iframe permission attributes in edit-mode preview while preserving full iframe permissions on the frontend.

= 1.9.7 =
* Added direct widget-scope detection, DOM render observation, and editor-only delegated click handling to improve Elementor preview playlist switching and playback controls.

= 1.9.6 =
* Improved Elementor editor preview interactions so playlist items, slider navigation, thumbnails, modals, and action buttons can handle clicks without editor selection handling interrupting playback.

= 1.9.5 =
* Stopped loading frontend widget assets in Elementor's top editor frame; assets now load in the preview iframe and frontend where the widget markup exists.

= 1.9.4 =
* Refactored frontend Skin CSS into shared rules with per-skin CSS variables for easier manual design changes.

= 1.9.3 =
* Removed hardcoded playlist item state defaults from Elementor controls so each Skin can provide its own current item border and background colors.

= 1.9.2 =
* Removed unused example preset JSON files from the plugin package.
* Updated documentation to reference Skin presets instead of removed Design Presets.

= 1.9.1 =
* Removed the overlapping Design Preset option and converted preset-specific looks into Skin options.
* Fixed light skin title colors by removing forced white title control defaults.
* Updated preset styling to use Skin-only settings.

= 1.9.0 =
* Removed the duplicate Light Mode setting in favor of the Skin system.
* Added Studio Dark, Editorial Light, and Creator Red skin options.
* Expanded skin styling to cover titles, stats, publisher text, descriptions, cards, buttons, search fields, scrollbars, and active playlist states.

= 1.8.9 =
* Set dark-mode title color defaults to white for header, main video, and playlist item titles.

= 1.8.8 =
* Added full Border and Box Shadow controls for playlist item Normal, Hover, and Active states.
* Added default playlist item background and border values so Elementor controls reflect the frontend defaults.

= 1.8.7 =
* Added full Elementor Border and Box Shadow controls for the playlist search field.
* Added a focus box shadow control for the playlist search field.

= 1.8.6 =
* Reorganized Playlist Items style controls into Normal, Hover, and Active tabs.
* Reorganized Navigation button style controls into Normal and Hover tabs.

= 1.8.5 =
* Added a dedicated Playlist Search style section with responsive input spacing, height, padding, radius, typography, normal colors, focus colors, and no-results text color.
* Added responsive action button gap control.
* Added responsive playlist thumbnail width and playlist play icon size controls.

= 1.8.4 =
* Changed playlist pause icon state to only show while the current item is playing.
* Added same-item click handling to pause or resume the inline YouTube player.

= 1.8.3 =
* Updated the active playlist item icon to show a pause state instead of the default play icon.

= 1.8.2 =
* Added Inside/Outside navigation position for playlist slider arrows.
* Reduced default mobile playlist arrow buttons to 30px with compact icons.

= 1.8.1 =
* Improved mobile spacing for main action buttons with compact two-column layout and smaller button sizing.

= 1.8.0 =
* Moved Elementor content and style control registration into a dedicated controls trait.
* Reduced the main widget class size so render/data logic is easier to maintain.

= 1.7.0 =
* Extracted YouTube API and oEmbed request handling into a dedicated API service class.
* Reduced the Elementor widget class responsibility by delegating remote request and cache handling.
* Replaced broad CSS transitions with property-specific transitions for better rendering performance.

= 1.6.3 =
* Changed playlist and slider item titles to plain text so links only appear in the active/main player section.

= 1.6.2 =
* Removed old compatibility loader files after the plugin filename migration.
* Removed the old activation-path migration helper; reactivate the plugin using motion-youtube-slider.php.

= 1.6.1 =
* Renamed the main plugin entry file to motion-youtube-slider.php.
* Renamed the widget include file to class-motion-youtube-slider-widget.php.
* Added compatibility loaders for the old file names and automatic active plugin path migration.

= 1.6.0 =
* Added editor-only placeholder videos when API sources have no cached data, so Elementor layouts remain editable without live API requests.
* Added screen-reader announcements for selected playlist videos.
* Added clearer design preset pairing guidance in the widget controls.
* Updated frontend localization strings and documentation for widget-level API key setup.

= 1.5.9 =
* Simplified the plugin settings page to only include the YouTube cache clear tool.
* Removed global default controls from the admin settings page.
* Widget defaults now come directly from the widget controls.

= 1.5.8 =
* Added editor-safe API mode to avoid repeated live YouTube API requests during Elementor editing.
* Added API key, Channel ID, and Playlist ID help guidance.
* Added uninstall cleanup for plugin options and cache.
* Rebuilt the release package.

= 1.5.7 =
* Publisher links now apply only to the active/main video area, not playlist item cards.

= 1.5.6 =
* Renamed the public plugin and widget branding to Motion YouTube Slider.
* Kept internal handles, saved option keys, and widget slug stable for backward compatibility.

= 1.5.5 =
* Improved Elementor editor preview asset loading and widget re-initialization after editor re-renders.

= 1.5.4 =
* Added stronger YouTube video, playlist, and channel URL parsing.
* Added search no-results feedback for screen readers and visual users.
* Added setup, layout, playback, search, and admin documentation.
* Added example design preset JSON files.

= 1.5.3 =
* Added automatic fallback URL for the See All Playlists link when the custom URL is empty.

= 1.5.2 =
* Added design presets for common playlist layouts.
* Added optional playlist search.
* Added editor-only cache status display.
* Added inline autoplay-next support using the YouTube iframe API.
* Improved API source guidance in widget controls.

= 1.5.1 =
* Added frontend script localization for translation-ready fallback labels.
* Added keyboard arrow, Home, and End navigation for playlist items.
* Added admin cache clearing for YouTube API and oEmbed responses.
* Added global defaults import/export tools.
* Improved thumbnail loading and iframe accessibility.

= 1.5.0 =
* Added optional frontend video description display.
* Added show/hide controls for publisher, video meta, and duration.
* Added manual YouTube oEmbed enrichment for empty manual title, publisher, publisher URL, and thumbnail fields.
* Added global plugin settings page for API key, cache duration, privacy mode, and default skin.
* Added skin preset guidance in widget settings.

= 1.4.0 =
* Added skin presets: YouTube Dark, Clean Light, and Carded.
* Added Open Video In setting for inline player, lightbox, or YouTube new tab.
* Added YouTube privacy mode for youtube-nocookie.com embeds.
* Added custom action button text and icon controls.
* Added manual video descriptions and richer VideoObject schema.
* Added API thumbnail quality controls.
* Added scrollbar color and width controls.
* Improved accessibility with aria-live, aria-pressed, and modal focus handling.
* Improved Elementor editor stability and asset registration.

= 1.3.0 =
* Added playlist-first layout controls, header settings, light mode, slider/scrollable playlist styles, and lightbox support.
