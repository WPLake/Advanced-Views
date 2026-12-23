<?php
// stub for the multilingual detection 
// labels and descriptions will be translated on the fly (from the PHPDoc comments) 

defined( 'ABSPATH' ) || exit;

// Git_Repository.php : labels

__("Repository ID", "acf-views");
__("Access Token", "acf-views");
__("Repository Name", "acf-views");

// Git_Repository.php : descriptions

__("To find your GitLab repository ID: <br> 1. Open your repository. <br> 2. In the 'Project Information' block on the right, click the three dots icon. <br> 3. Click 'Copy project ID'.", "acf-views");
__("To get your GitLab access token: <br> 1. Open your GitLab profile. <br> 2. In the left menu, open 'Access → Personal Access Tokens'. <br> 3. Create a token with the 'api' scope and copy it. <br> Group and Project tokens also work if you have a paid GitLab account.", "acf-views");
__("Assign a name to your repository, which will appear as a new tab in the list table.", "acf-views");

// Mount_Point_Settings.php : labels

__("Location", "acf-views");
__("All Posts of selected Post Types", "acf-views");
__("Specific Posts", "acf-views");
__("Settings", "acf-views");
__("Anchor String", "acf-views");
__("Binding Position", "acf-views");
__("Shortcode Attributes", "acf-views");

// Mount_Point_Settings.php : descriptions

__("Bind to every post of the selected post types. A post matching either this field or 'Specific Posts' gets the Layout. <br> Leave empty to use only the specific posts.", "acf-views");
__("Bind to these individual posts, independently of the \"All Posts\" setting.", "acf-views");
__("A word or HTML fragment in the post content to bind next to. <br> Only its first occurrence is used, and the row is skipped if it isn't found. <br> Leave empty to use the whole post content.", "acf-views");
__("Before or after the anchor string, or Instead, which replaces it with the Layout.", "acf-views");
__("Add attributes to the shortcode, e.g. 'post-selections=\"x\"'. <br> Note: only the 'id' attribute will be provided automatically.", "acf-views");

// Mount_Point_Settings.php : choices

__("Before the Anchor", "acf-views");
__("After the Anchor", "acf-views");
__("Instead of the Anchor (replace)", "acf-views");

// Plugin_Settings.php : labels

__("General", "acf-views");
__("Development Mode", "acf-views");
__("Theme Storage", "acf-views");
__("Disable Automatic Reports", "acf-views");
__("Layout Defaults", "acf-views");
__("Template Engine", "acf-views");
__("Web Components Type", "acf-views");
__("Classes Generation", "acf-views");
__("Sass Template (for Theme Storage)", "acf-views");
__("Cross-installation Repositories", "acf-views");
__("Git Repositories", "acf-views");
__("Editing Experience", "acf-views");
__("Live Reload Interval (in Seconds)", "acf-views");
__("Live Reload Inactive Delay (in Seconds)", "acf-views");
__("Optimize Edit Screen Performance", "acf-views");

// Plugin_Settings.php : descriptions

__("Enable to show quick access links on the front, make error messages more detailed and write debug entries to the log. Applies only to users who can manage the plugin. <br> To enable it for a single page, use the \"Enable on-page Dev Mode\" item in the admin bar.", "acf-views");
__("Enable to store Layout and Post Selection data inside the child theme folder (instead of the database). Switching it on or off moves the existing data. <br> This allows you to edit files using your favourite editor (IDE), and do version control with auto sync. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/file-system-storage'>Read more</a> <br> Important: you should use a <a target='_blank' href='https://developer.wordpress.org/themes/advanced-topics/child-themes/'>child theme</a>, otherwise automatic theme updates will erase the data.", "acf-views");
__("Tick to stop sending automatic error and usage reports to the developers. They enable faster issue resolution and plugin improvement, and don't include any private or sensitive information. <br> Note: In Advanced Views Pro, the license key/domain pair is always sent, regardless of this setting.", "acf-views");
__("Default <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/smart-templates'>template engine</a> for new Layouts. Existing Layouts aren't affected. Default: Twig.", "acf-views");
__("Default web component type for new Layouts. Existing Layouts aren't affected. Default: Classic.", "acf-views");
__("Default classes generation in the Default Template of new Layouts. Existing Layouts aren't affected. Default: BEM.", "acf-views");
__("Default content of the 'style.scss' file for new Layouts, useful e.g. when <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/file-system-storage/advanced-usage'>Tailwind is in use</a>. Existing Layouts aren't affected. <br> If empty, 'style.scss' isn't created. Applies only when Theme Storage is enabled.", "acf-views");
__("Save Layouts and Post Selections to your GitLab repository to build your own library and reuse them on other websites. <br> Atm only GitLab is supported. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/workflow/cross-installation-components'>Read more</a>", "acf-views");
__("Controls how often refresh requests are sent while on-page Live Reload is active. <br> Enable it with the \"Enable on-page Live Reload\" item in the admin bar (users who can manage the plugin only). <br> A smaller number means faster updates, but increases server load. <br> Default: 5.", "acf-views");
__("Controls how long, with no mouse movement, before on-page Live Reload pauses; moving the mouse resumes it. <br> A smaller number reduces server load, but you'll wait for a refresh after returning. <br> Not applied on mobile, where reloading never pauses. <br> Default: 20.", "acf-views");
__("Enable to improve loading speed by removing third-party scripts and styles (other plugins, the theme) from the Layout and Post Selection edit screens. <br> Note: This can significantly reduce load times on plugin-heavy sites. However, with some themes, it may cause layout issues on these screens. If the editor takes too long to load, the screen shows a notice linking back to this setting.", "acf-views");

// Plugin_Settings.php : buttons

__("Add Repository", "acf-views");

// Plugin_Settings.php : choices

__("Classic (no CSS isolation)", "acf-views");
__("Declarative Shadow DOM (CSS isolated", "acf-views");
__("JS Shadow DOM (CSS isolated", "acf-views");
__("None", "acf-views");
__("BEM style", "acf-views");
__("None", "acf-views");

// Tools_Settings.php : labels

__("Export", "acf-views");
__("Export All Layouts", "acf-views");
__("Export All Post Selections", "acf-views");
__("Export Specific Layouts", "acf-views");
__("Export Specific Post Selections", "acf-views");
__("Import", "acf-views");
__("Select a File to Import", "acf-views");
__("Version Migration", "acf-views");
__("Upgrade from Version", "acf-views");
__("Backup Current Version", "acf-views");
__("Download Version Backup", "acf-views");
__("Debugging", "acf-views");
__("Flush Caches", "acf-views");
__("Generate Debug Dump", "acf-views");
__("Layouts to Include in the Dump", "acf-views");
__("Post Selections to Include in the Dump", "acf-views");
__("Error Logs", "acf-views");
__("Internal Logs", "acf-views");

// Tools_Settings.php : descriptions

__("Select Layouts to be exported", "acf-views");
__("Select Post Selections to be exported", "acf-views");
__("Use the .txt file exported from this page. Note: existing Layouts and Post Selections with the same unique IDs are overwritten.", "acf-views");
__("If the automatic version migration was interrupted, enter your previous Advanced Views version number here (e.g., 3.8.0) and press 'Apply the Action'. <br> The migrations released after that version will re-run on the next page load. The version can't be higher than the current one.", "acf-views");
__("Turn this on and click 'Apply the Action' to back up all Layouts and Post Selections as they are now. <br> An existing backup of the current version is replaced. The new backup appears in the 'Download Version Backup' list below.", "acf-views");
__("A backup of all Layouts and Post Selections is made automatically before each version migration, and the latest ones are kept. <br> Select a version and press 'Apply the Action' to download the data as it was before that upgrade. The file can be imported on the Import tab.", "acf-views");
__("Flushes the site's object cache (e.g., Redis) and PHP OPcache, including plugin-related cache.", "acf-views");
__("Turn this on and click 'Apply the Action' to download the file. <br> The logs below and other information about your server environment will be included. Send this to Advanced Views Support on request.", "acf-views");
__("Select the Layout items related to your issue to include them in the debug dump.", "acf-views");
__("Select the Post Selection items related to your issue to include them in the debug dump.", "acf-views");
__("Contains PHP warnings and errors related to the plugin. The error logs are deleted upon plugin upgrade or deactivation.", "acf-views");
__("Contains the plugin's info, warning and debug messages. <br> Debug messages are recorded only when the development mode is enabled in <a target='_blank' href='/wp-admin/edit.php?post_type=acf_views&page=acf-views-settings'>the settings</a>. <br> Deleted upon plugin deactivation.", "acf-views");

// Field_Settings.php : labels

__("Field", "acf-views");
__("Taxonomy", "acf-views");
__("Options", "acf-views");
__("Label", "acf-views");
__("Link Label", "acf-views");
__("Open Link in a New Tab", "acf-views");
__("Hide Map", "acf-views");
__("Image Size", "acf-views");
__("Gallery Layout", "acf-views");
__("Enable Lightbox", "acf-views");
__("Enable Slider", "acf-views");
__("Map Marker Icon", "acf-views");
__("Map Marker Icon Title", "acf-views");
__("With Lightbox", "acf-views");
__("Masonry: Row Min Height", "acf-views");
__("Masonry: Gutter", "acf-views");
__("Masonry: Mobile Gutter", "acf-views");
__("Template", "acf-views");
__("Identifier", "acf-views");
__("Default Value", "acf-views");
__("Show Even When Empty", "acf-views");
__("Separator Between Values", "acf-views");
__("Show Address from the Map", "acf-views");
__("Map Address Format", "acf-views");
__("Object Layout", "acf-views");

// Field_Settings.php : descriptions

__("Field to display", "acf-views");
__("Taxonomy whose terms are displayed", "acf-views");
__("Caption shown before the value. Leave empty for none.", "acf-views");
__("Text of the link. Leave empty to use the default.", "acf-views");
__("By default, this setting is inherited from the field value, if available. Turn it on to always open in a new tab.", "acf-views");
__("The Map is shown by default. Turn this on to hide the map", "acf-views");
__("The image size to use. It determines the image src.", "acf-views");
__("Select the gallery layout type. Customize the layout after saving, by editing the JavaScript Snippet in the Frontend tab", "acf-views");
__("Select the lightbox library to enable. Customize the lightbox after saving, by editing the JavaScript Snippet in the Frontend tab", "acf-views");
__("Select the slider library to enable. <br> Customize the slider after saving, by editing the JavaScript Snippet in the Frontend tab", "acf-views");
__("Customize the Map Marker by using your own icon or uploading an image from <a target='_blank' href='https://www.flaticon.com/free-icons/google-maps'>Flaticon</a> (.png, .jpg allowed). <br> Dimensions of 32x32px is recommended", "acf-views");
__("Shown when mouse hovers on Map Marker", "acf-views");
__("If enabled, image(s) will include a zoom icon on hover, and when clicked, a popup with a larger image will appear", "acf-views");
__("Minimum height of a row in px", "acf-views");
__("Margin between items in px", "acf-views");
__("Margin between items on mobile in px", "acf-views");
__("Unique within this Layout. Used in CSS classes and template variables. <br> Allowed symbols: letters, numbers, underscore and dash.", "acf-views");
__("Value shown when the field is empty.", "acf-views");
__("By default, empty fields are hidden. <br> Turn on to show the field even when it has no value.", "acf-views");
__("Used when several values are selected. HTML is supported.", "acf-views");
__("The address is hidden by default. Turn this on to show the address from the map", "acf-views");
__("Use these variables to format your map address: <br> &#36;street_number&#36;, &#36;street_name&#36;, &#36;city&#36;, &#36;state&#36;, &#36;post_code&#36;, &#36;country&#36; <br> HTML is also supported. If left empty the address is not shown.", "acf-views");
__("By default, an Object field is rendered in the Layout template as an HTML link to the selected object. <br><br> To display fields from within the selected object, assign a separate Layout with the target object fields. <br><br> Example: To display an excerpt from a Post Object, create a separate Layout with the Post Excerpt field and assign it here. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/relational/relationship-field'>Read more</a>", "acf-views");

// Field_Settings.php : choices

__("None", "acf-views");
__("Classic Masonry (macy v2", "acf-views");
__("Flat Masonry (acf-views", "acf-views");
__("Inline-Gallery (lightgallery v2", "acf-views");
__("None", "acf-views");
__("LightGallery v2 (47.1KB js", "acf-views");
__("Simple (no settings", "acf-views");
__("None", "acf-views");
__("Splide v4 (29.8KB js", "acf-views");

// Item_Settings.php : labels

__("Field", "acf-views");
__("Group", "acf-views");
__("Sub Fields", "acf-views");
__("Sub Fields", "acf-views");

// Item_Settings.php : descriptions

__("Field group that holds the field below", "acf-views");
__("Fields displayed inside this repeater or group", "acf-views");

// Item_Settings.php : buttons

__("Add Sub Field", "acf-views");

// Layout_Settings.php : labels

__("Layout Name", "acf-views");
__("Layout", "acf-views");
__("Type", "acf-views");
__("Display Format", "acf-views");
__("Item Fields", "acf-views");
__("Admin Note", "acf-views");
__("Register Custom Gutenberg Block", "acf-views");
__("Parent Field Group (only for nested Repeater or Flexible)", "acf-views");
__("Parent Field", "acf-views");
__("Template", "acf-views");
__("(read-only)", "acf-views");
__("PHP Controller", "acf-views");
__("Render When All Field Values Are Empty", "acf-views");
__("Template Engine", "acf-views");
__("Web Component Type", "acf-views");
__("Preserve Unnecessary Wrappers", "acf-views");
__("Class Naming", "acf-views");
__("Classes Generation", "acf-views");
__("BEM Block Name", "acf-views");
__("CSS Classes", "acf-views");
__("Add Type-Based Classes", "acf-views");
__("Use the Post ID as the Layout ID in the Markup (Legacy)", "acf-views");
__("Frontend", "acf-views");
__("CSS Snippet", "acf-views");
__("JavaScript Snippet", "acf-views");
__("Preview", "acf-views");
__("Preview Notes", "acf-views");
__("Preview", "acf-views");
__("Permissions", "acf-views");
__("Permissions", "acf-views");
__("Show Only To Roles", "acf-views");
__("Hide from Roles", "acf-views");
__("Binding", "acf-views");
__("Binding Notes", "acf-views");
__("Bindings", "acf-views");
__("Embedding", "acf-views");
__("Embedding Notes", "acf-views");
__("Source Type", "acf-views");
__("Options Page", "acf-views");
__("Post Selections", "acf-views");
__("Posts", "acf-views");
__("Users", "acf-views");
__("Taxonomies", "acf-views");
__("Term IDs", "acf-views");
__("Comment IDs", "acf-views");
__("Menus", "acf-views");
__("With Gutenberg Block", "acf-views");
__("Use the Post ID in the Gutenberg Block's Name", "acf-views");

// Layout_Settings.php : descriptions

__("The internal name of the Layout, visible on the list screen.", "acf-views");
__("The kind of data the Layout displays.", "acf-views");
__("Single: renders one item. <br> Multiple: renders all items from a list.", "acf-views");
__("Assigned fields automatically loaded into the template. <br> Tip: drag the number column to reorder.", "acf-views");
__("Add a short note about this Layout's purpose. <br> Note: only shown on the Layouts list in the admin.", "acf-views");
__("Registers this Layout as its own <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/features/custom-gutenberg-blocks'>custom Gutenberg block</a>, built with the selected vendor (ACF, Meta Box or Pods). <br><br> Note: this is separate from the built-in Advanced Views block.", "acf-views");
__("Choose a Parent group when setting up Nested repeater or Flexible layout.", "acf-views");
__("The <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/group-field'>group</a>, <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/repeater-field'>repeater</a> or <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/flexible-field'>flexible</a> field this Layout renders. Fill it in only for nested (internal) Layouts.", "acf-views");
__("The Default Template is regenerated on every save and used until you write a Custom Template. Use it as a reference for your own. <br><br> <strong>Full-Screen Mode:</strong> Click the brackets icon on the right to expand the editor. <br> <strong>Format Code:</strong> Press <strong>Ctrl (Cmd) + Alt + L</strong> to automatically format the code. <br> <strong>Search &amp; Replace:</strong> Press <strong>Ctrl + F</strong> to search for or replace text.", "acf-views");
__("By customizing the PHP Controller instance you can add extra variables to the template and define the AJAX and REST API handlers. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/layout-controller'>Read more</a> <br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).", "acf-views");
__("By default the Layout is skipped when none of its fields has a value. <br> Enable it to render anyway, e.g. when the template has its own logic or output.", "acf-views");
__("Choose one of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/smart-templates'>supported template engines</a>, which will be used for this Layout.", "acf-views");
__("Wraps the Layout in a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/javascript-code'>web component</a> (custom element), so the JavaScript code can use <code>this</code> for the current instance. The Shadow DOM options also isolate the CSS. <br><br> Set it to 'None' to use the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/component-options/interactivity-api'>WP Interactivity API</a>.", "acf-views");
__("By default, empty wrappers in the markup are skipped to optimize the output. For example, the '__row' wrapper will be skipped if there is no field label. <br> Enable this feature if you need all the wrappers in the output.", "acf-views");
__("Whether the Default Template gets BEM classes.", "acf-views");
__("The <a target='_blank' href='https://getbem.com/introduction/'>BEM</a> block name used in the markup and in the CSS shortcuts. Leave empty for the default ('avf-layout').", "acf-views");
__("Add a class name without a dot (e.g. “class-name”) or multiple classes with single space as a delimiter (e.g. “class-name1 class-name2”). <br> These classes are added to the wrapping HTML element. <a target='_blank' href='https://www.w3schools.com/cssref/sel_class.asp'>Learn more about CSS Classes</a>.", "acf-views");
__("By default, the field name is added as a prefix to all inner classes. For example, the image within the 'avatar' field will have the '__avatar-image' class. <br> Enabling this setting adds the generic class as well, such as '__image'. This feature can be useful if you want to apply styles based on field types.", "acf-views");
__("Note: For backward compatibility purposes only. Enable this option if you have external CSS selectors that rely on outdated digital IDs.", "acf-views");
__("Your CSS rules. They are added within &lt;style&gt;&lt;/style&gt; tags only to pages that contain this Layout. <br><br> Press Ctrl (Cmd) + Alt + L to format the code; Ctrl + F to search/replace; Ctrl + Space for autocomplete. <br><br> Magic shortcuts: <br><br>  1. '#layout' as a unique instance selector, will be replaced with '.avf-layout--id--{x}' <br> 2. '#layout__' as a full element selector, so '#layout__element' will be replaced with '.avf-layout--id--{x} .avf-layout__element' <br> 3. '#this' as a short element selector, so '#this__element' will be replaced with '.avf-layout__element' <br> Note: all the shortcuts are compatible with the BEM name option.", "acf-views");
__("Your JavaScript code: configure libraries or add custom logic. <br><br> By default the Layout is a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/javascript-code'>web component</a>: the code runs once per instance, and <code>this</code> is the current instance. <br><br> If the Web Component Type is 'None', the code is plain JavaScript, e.g. for the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/component-options/interactivity-api'>WP Interactivity API</a>. <br><br> It is added within &lt;script type='module'&gt;&lt;/script&gt; tags only to pages that contain this Layout. <br><br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).", "acf-views");
__("The Layout is shown only to users with the selected roles. Leave empty for no restriction.", "acf-views");
__("The Layout is hidden from users with the selected roles. Leave empty for no restriction.", "acf-views");
__("Automatically inserts this Layout's shortcode into the content (<code>the_content</code>) of single posts, in the main loop only. Use it where you can't place the shortcode by hand. <a target=\"_blank\" href=\"https://wplake.gitbook.io/advanced-views/display-content/mount-points-pro\">Read more</a>", "acf-views");
__("'Context-driven' takes the item(s) from the current context (the current page, user or loop item, the main query posts). 'Defined' sets the source explicitly in the shortcode.", "acf-views");
__("Slug of the options page to load the fields from. Leave empty to use the default 'options' page.", "acf-views");
__("The posts of the selected Post Selections are displayed in the given order, without de-duplication. Can't be combined with the 'Posts' field.", "acf-views");
__("Specific posts (Pages, CPT items, Products). Can't be combined with the 'Post Selections' field.", "acf-views");
__("Specific users.", "acf-views");
__("All the terms of the selected taxonomies are displayed, in the given order. Can't be combined with the 'Term IDs' field.", "acf-views");
__("Specific taxonomy term IDs. Can't be combined with the 'Taxonomies' field. Separate multiple IDs with a comma, e.g. 12,34,56.", "acf-views");
__("Specific comment IDs. Separate multiple IDs with a comma, e.g. 12,34,56.", "acf-views");
__("Specific menus.", "acf-views");
__("This field is deprecated.", "acf-views");
__("Note: For backward compatibility purposes only.", "acf-views");

// Layout_Settings.php : buttons

__("Add Field", "acf-views");
__("Add Binding", "acf-views");

// Layout_Settings.php : choices

__("Post (of any type)", "acf-views");
__("User", "acf-views");
__("Term (of any taxonomy)", "acf-views");
__("Comment", "acf-views");
__("Menu", "acf-views");
__("Options Page", "acf-views");
__("Custom (e.g. nested repeater row)", "acf-views");
__("Single Item", "acf-views");
__("Multiple Items", "acf-views");
__("Off", "acf-views");
__("ACF Block", "acf-views");
__("Meta Box Block", "acf-views");
__("Pods Block", "acf-views");
__("Classic (no CSS isolation)", "acf-views");
__("Declarative Shadow DOM (CSS isolated", "acf-views");
__("JS Shadow DOM (CSS isolated", "acf-views");
__("None", "acf-views");
__("BEM style", "acf-views");
__("None", "acf-views");
__("Context-driven", "acf-views");
__("Defined", "acf-views");

// Repeater_Field_Settings.php : labels

__("Field", "acf-views");
__("Sub Field", "acf-views");

// Repeater_Field_Settings.php : descriptions

__("Field inside the selected repeater or group. <a target='_blank' href='https://www.advancedcustomfields.com/resources/repeater/'>Learn more about Repeater Fields</a>", "acf-views");

// Meta_Field_Settings.php : labels

__("Field", "acf-views");
__("Field Group", "acf-views");
__("Field", "acf-views");
__("Condition", "acf-views");
__("Value", "acf-views");
__("Value Source", "acf-views");
__("Value", "acf-views");
__("Dynamic Source", "acf-views");
__("Source Field Group", "acf-views");
__("Source Field", "acf-views");
__("Date Modifier", "acf-views");
__("URL Parameter Name", "acf-views");
__("Shortcode Argument Name", "acf-views");

// Meta_Field_Settings.php : descriptions

__("The field whose value is compared.", "acf-views");
__("Static: a fixed value. <br> Dynamic: resolved when the page is shown.", "acf-views");
__("Can be empty, to compare with an empty string.", "acf-views");
__("The group of the context post's field to use.", "acf-views");
__("The field of the context post whose value is used.", "acf-views");
__("Optionally enter a <a target='_blank' href='https://www.php.net/manual/en/function.strtotime.php'>relative date modifier</a> (e.g. <strong>+1 day</strong>, <strong>-1 week</strong>) to offset the current date/time. Leave empty to use the current date/time as-is.", "acf-views");
__("Name of the URL parameter (from &#36;_GET) whose value is used.", "acf-views");
__("Name of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/embedding-shortcode'>shortcode argument</a> whose value is used.", "acf-views");

// Meta_Field_Settings.php : choices

__("Equal to (=)", "acf-views");
__("Not equal to (!=)", "acf-views");
__("Greater than (>)", "acf-views");
__("At least (>=)", "acf-views");
__("Less than (<)", "acf-views");
__("At most (<=)", "acf-views");
__("Contains", "acf-views");
__("Does not contain", "acf-views");
__("Exists", "acf-views");
__("Does not exist", "acf-views");

// Meta_Filter_Settings.php : labels

__("Meta Filters", "acf-views");
__("Filter Policy", "acf-views");

// Meta_Filter_Settings.php : descriptions

__("Filters define which posts match. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/filters/meta-filters'>Read more</a> <br> To see the resulting query, update the Post Selection and check 'Query arguments' in the 'Preview' tab.", "acf-views");
__("All: a post must satisfy every filter. Any: at least one filter is enough.", "acf-views");

// Meta_Filter_Settings.php : buttons

__("Add Meta Filter", "acf-views");

// Meta_Filter_Settings.php : choices

__("Match All Filters", "acf-views");
__("Match Any Filter", "acf-views");

// Meta_Rule_Settings.php : labels

__("Filter Conditions", "acf-views");
__("Condition Policy", "acf-views");

// Meta_Rule_Settings.php : descriptions

__("Field conditions of this filter.", "acf-views");
__("All: a post must meet every condition above. Any: at least one is enough. <br> Filters themselves are combined by the outer 'Filter Policy' option.", "acf-views");

// Meta_Rule_Settings.php : buttons

__("Add Filter Condition", "acf-views");

// Meta_Rule_Settings.php : choices

__("Match All Conditions", "acf-views");
__("Match Any Condition", "acf-views");

// Post_Selection_Layout_Settings.php : labels

__("Screen Size", "acf-views");
__("Arrange", "acf-views");
__("Amount of Columns", "acf-views");
__("Horizontal Gap", "acf-views");
__("Vertical Gap", "acf-views");

// Post_Selection_Layout_Settings.php : descriptions

__("Controls to which screen size the rule applies", "acf-views");
__("Choose how items are arranged", "acf-views");
__("Define how many columns each row should have. By default, columns have equal width", "acf-views");
__("Horizontal gap between items. Format: '10px'. Possible units are 'px', '%', 'em/rem'", "acf-views");
__("Vertical gap between items. Format: '10px'. Possible units are 'px', '%', 'em/rem'", "acf-views");

// Post_Selection_Layout_Settings.php : choices

__("Mobile", "acf-views");
__("Tablet (> 576px)", "acf-views");
__("Desktop (> 992px)", "acf-views");
__("Large Desktop (> 1400px)", "acf-views");
__("Row", "acf-views");
__("Column", "acf-views");
__("Grid", "acf-views");

// Post_Selection_Settings.php : labels

__("Selection Name", "acf-views");
__("Selection", "acf-views");
__("Posts Source", "acf-views");
__("Post Types", "acf-views");
__("Post Statuses", "acf-views");
__("Posts Limit", "acf-views");
__("Use Only These Posts", "acf-views");
__("Exclude Posts", "acf-views");
__("Admin Note", "acf-views");
__("Taxonomy Filters", "acf-views");
__("Taxonomy Filters", "acf-views");
__("Meta Filters", "acf-views");
__("Custom Filters", "acf-views");
__("PHP Controller", "acf-views");
__("Sorting", "acf-views");
__("Sort by", "acf-views");
__("Field Group", "acf-views");
__("Field", "acf-views");
__("Sort Order", "acf-views");
__("Ignore Sticky Posts", "acf-views");
__("Preview", "acf-views");
__("Context Post", "acf-views");
__("Results", "acf-views");
__("WP_Query Preview", "acf-views");

// Post_Selection_Settings.php : descriptions

__("The internal name of the Post Selection, visible on the list screen.", "acf-views");
__("Posts Query: fetch posts by the filters in the tabs below. <br> Page context: use the posts of the page where this is inserted (archive, author, category).", "acf-views");
__("Only posts of the selected types are returned.", "acf-views");
__("Only posts with the selected statuses are returned.", "acf-views");
__("Maximum number of posts to return. Use -1 for no limit.", "acf-views");
__("Limits the query to the selected posts; the other filters apply within them. <br> Choose 'Order of selected posts' in 'Sort by' to keep your order.", "acf-views");
__("Posts to skip, even if they match the filters. <br> Ignored when 'Use only these posts' is set.", "acf-views");
__("A private note, shown only in the Post Selections list.", "acf-views");
__("Return additional <a target='_blank' href='https://developer.wordpress.org/reference/classes/wp_query/#parameters'>WP_Query arguments</a>; they are merged over the filters above, so a returned key replaces the same one from the filters. <br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).", "acf-views");
__("Default: newest first (sticky posts may come first). <br> Meta value: sort by a custom field, chosen below. <br> Order of selected posts: keeps the order from 'Use only these posts'.", "acf-views");
__("The field whose value is used for sorting. Posts without a value for it are left out of the results.", "acf-views");
__("Not applied for Random or Order of selected posts.", "acf-views");
__("Check to stop sticky posts from moving to the top of the first page. <a target='_blank' href='https://wordpress.org/support/article/sticky-posts/'>Learn more about Sticky Posts</a>.", "acf-views");
__("Optional. The post used as the page context in the preview, for Selections that depend on it (e.g. dynamic filter values). Update the Post Selection to refresh.", "acf-views");
__("The first 20 matched posts.", "acf-views");
__("The resulting WP_Query arguments (read-only). Update the Post Selection to refresh.", "acf-views");

// Post_Selection_Settings.php : choices

__("Posts Query", "acf-views");
__("Page context", "acf-views");
__("Default", "acf-views");
__("ID", "acf-views");
__("Menu order", "acf-views");
__("Meta value", "acf-views");
__("Meta value (number)", "acf-views");
__("Author", "acf-views");
__("Title", "acf-views");
__("Slug", "acf-views");
__("Type", "acf-views");
__("Date", "acf-views");
__("Modified", "acf-views");
__("Parent", "acf-views");
__("Random", "acf-views");
__("Comment count", "acf-views");
__("Order of selected posts", "acf-views");
__("Ascending", "acf-views");
__("Descending", "acf-views");

// Tax_Field_Settings.php : labels

__("Taxonomy", "acf-views");
__("Taxonomy", "acf-views");
__("Condition", "acf-views");
__("Term", "acf-views");
__("Term Source", "acf-views");
__("Term", "acf-views");
__("Dynamic Source", "acf-views");
__("Source Field Group", "acf-views");
__("Source Field", "acf-views");
__("Shortcode Argument Name", "acf-views");

// Tax_Field_Settings.php : descriptions

__("The posts must have, or must not have, the term.", "acf-views");
__("Static: a fixed term. <br> Dynamic: resolved when the page is shown.", "acf-views");
__("The group of the field that holds the term ID.", "acf-views");
__("A field of the context post that stores term IDs (e.g. an ACF Taxonomy field).", "acf-views");
__("Name of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/embedding-shortcode'>shortcode argument</a> that passes the term ID.", "acf-views");

// Tax_Field_Settings.php : choices

__("Has any term", "acf-views");
__("Has no terms", "acf-views");
__("Has a specific term", "acf-views");
__("Doesn't have a specific term", "acf-views");

// Tax_Filter_Settings.php : labels

__("Taxonomy Filters", "acf-views");
__("Filter Policy", "acf-views");

// Tax_Filter_Settings.php : descriptions

__("Filters define which posts match. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/filters/taxonomy-filters'>Read more</a> <br> To see the resulting query, update the Post Selection and check 'Query arguments' in the 'Preview' tab.", "acf-views");
__("All: a post must satisfy every filter. Any: at least one filter is enough.", "acf-views");

// Tax_Filter_Settings.php : buttons

__("Add Taxonomy Filter", "acf-views");

// Tax_Filter_Settings.php : choices

__("Match All Filters", "acf-views");
__("Match Any Filter", "acf-views");

// Tax_Rule_Settings.php : labels

__("Filter Conditions", "acf-views");
__("Condition Policy", "acf-views");

// Tax_Rule_Settings.php : descriptions

__("Taxonomy conditions of this filter.", "acf-views");
__("All: a post must meet every condition above. Any: at least one is enough. <br> Filters themselves are combined by the outer 'Filter Policy' option.", "acf-views");

// Tax_Rule_Settings.php : buttons

__("Add Filter Condition", "acf-views");

// Tax_Rule_Settings.php : choices

__("Match All Conditions", "acf-views");
__("Match Any Condition", "acf-views");

// Templated_Selection_Settings.php : labels

__("Binding", "acf-views");
__("Binding", "acf-views");
__("Output", "acf-views");
__("Layout for Results", "acf-views");
__("No Posts Found Message", "acf-views");
__("Enable Slider", "acf-views");
__("Enable Responsive Rules", "acf-views");
__("Responsive Rules", "acf-views");
__("Pagination", "acf-views");
__("With Pagination", "acf-views");
__("Pagination Type", "acf-views");
__("'Load More' Button Label", "acf-views");
__("Posts Per Page", "acf-views");
__("Template", "acf-views");
__("(read-only)", "acf-views");
__("Template Engine", "acf-views");
__("Styles & Scripts", "acf-views");
__("CSS Snippet", "acf-views");
__("JavaScript Snippet", "acf-views");
__("Web Component Type", "acf-views");
__("Classes Generation", "acf-views");
__("BEM Unique Name", "acf-views");
__("CSS Classes", "acf-views");
__("Use the Post ID as the Post Selection ID in the Markup", "acf-views");

// Templated_Selection_Settings.php : descriptions

__("'Bind' this item to a location that doesn't support shortcodes. Binding uses 'the_content' theme hook. <a target=\"_blank\" href=\"https://wplake.gitbook.io/advanced-views/display-content/mount-points-pro\">Read more</a>", "acf-views");
__("Assigned Layout is used to display every post from the query results.", "acf-views");
__("Add a message that will be displayed if there are no results. Leave empty for no message.", "acf-views");
__("Select the slider library to enable. <br> Customize the slider after saving, by editing the JS Code in the Styles & Scripts tab.", "acf-views");
__("When enabled responsive CSS styles are added to the CSS Code field. These styles are automatically updated each time you save. <br>Tip: If you’d like to edit the Post Selection CSS manually, simply disable this option. Disabling this does not remove the previously added CSS Code.", "acf-views");
__("These rules control Post Selection items responsiveness. <br>Note: These rules are inherited from small to large. For example: If you’ve set up 'Mobile' and 'Desktop' screen rules, then 'Tablet' will have the same rules as 'Mobile' and 'Large Desktop' will have the same rules as 'Desktop'.", "acf-views");
__("If enabled then the selected pagination type is applied and the 'Posts per page' rule takes effect. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/features/posts-pagination'>Read more</a>.", "acf-views");
__("Defines a way in which user can load more. For 'Load More Button' and 'Page Numbers' cases a special markup will be added to the Post Selection automatically, you can style it in the Styles & Scripts tab.", "acf-views");
__("Define a Custom label for the load more button.", "acf-views");
__("Controls how many posts will be displayed initially and how many posts will be appended every time when user triggers 'Load More'. Total amount of posts is limited by the 'Posts limit' field in the 'Basics' tab.", "acf-views");
__("The Default Template is updated automatically and remains in use until a Custom Template is provided. Use it as a reference when creating your own template. <br><br> <strong>Full-Screen Mode:</strong> Click the brackets icon on the right to expand the editor. <br> <strong>Format Code:</strong> Press <strong>Ctrl (Cmd) + Alt + L</strong> to automatically format the code. <br> <strong>Search &amp; Replace:</strong> Press <strong>Ctrl + F</strong> to search for or replace text.", "acf-views");
__("Choose one of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/smart-templates'>supported template engines</a>, which will be used for this Post Selection.", "acf-views");
__("Define your CSS style rules. <br> Rules defined here will be added within &lt;style&gt;&lt;/style&gt; tags ONLY to pages that have this Post Selection. <br><br> Press Ctrl (Cmd) + Alt + L to format the code; Ctrl + F to search/replace; Ctrl + Space for autocomplete. <br><br> Magic shortcuts are available: <br><br>  1. '#selection' as a unique instance selector, will be replaced with '.avf-selection--id--{x}' <br> 2. '#selection__' as a full element selector, so '#selection__element' will be replaced with '.avf-selection--id--{x} .avf-selection__element' <br> 3. '#this' as a short element selector, so '#this__element' will be replaced with '.avf-selection__element' <br> Note: all the shortcuts are compatible with the BEM name option.", "acf-views");
__("Configure libraries or add custom code to your Post Selection.<br><br> By default, the Post Selection is a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/code-fields/javascript-code'>web component</a>, so this code will be executed once for every instance, and 'this', that refers to the current instance, is available. <br><br> If the Web Component Type is set to none, the js code here is plain, and can be used for any goals, including <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/component-options/interactivity-api'>WP Interactivity API</a>. <br><br> The code snippet will be added within &lt;script type='module'&gt;&lt;/script&gt; tags ONLY to pages that have this Post Selection. <br><br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).", "acf-views");
__("By default, every Post Selection is a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/code-fields/javascript-code'>web component</a>, which allows you to work easily with the element in the JS code field. <br><br> Set it to 'None' if you're going to use the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/component-options/interactivity-api'>WP Interactivity API</a>.", "acf-views");
__("Controls classes generation in the Default Template.", "acf-views");
__("Define a unique <a target='_blank' href='https://getbem.com/introduction/'>BEM name</a> for the element that will be used in the markup, or leave it empty to use the default ('avf-selection').", "acf-views");
__("Add a class name without a dot (e.g. 'class-name') or multiple classes with single space as a delimiter (e.g. 'class-name1 class-name2'). These classes are added to the wrapping HTML element. <a target='_blank' href='https://www.w3schools.com/cssref/sel_class.asp'>Learn more about CSS Classes</a>.", "acf-views");
__("Note: For backward compatibility purposes only. Enable this option if you have external CSS selectors that rely on outdated digital IDs.", "acf-views");

// Templated_Selection_Settings.php : buttons

__("Add Binding", "acf-views");
__("Add Rule", "acf-views");

// Templated_Selection_Settings.php : choices

__("None", "acf-views");
__("Splide v4 (29.8KB js", "acf-views");
__("Load More Button", "acf-views");
__("Infinity Scroll", "acf-views");
__("Page Numbers", "acf-views");
__("Classic (no CSS isolation)", "acf-views");
__("Declarative Shadow DOM (CSS isolated", "acf-views");
__("JS Shadow DOM (CSS isolated", "acf-views");
__("None", "acf-views");
__("BEM style", "acf-views");
__("None", "acf-views");