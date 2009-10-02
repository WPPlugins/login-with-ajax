=== Login With Ajax ===

Contributors: netweblogic
Tags: Login, Ajax, Redirect, BuddyPress, MU, WPMU, sidebar, admin, widget
Requires at least: 2.7
Tested up to: 2.8.4
Stable tag: 1.3.1

Add smooth ajax during login, avoid screen refreshes and choose where users get redirected to upon login/logout. Supports SSL, MU, and BuddyPress.

== Description ==

For sites that need user logins and would like to avoid the normal wordpress login, this plugin adds the capability of placing a login widget in the sidebar with smooth AJAX login effects.

Some of the features:

* Login without refreshing your screen!
* Password retrieval now available within the widget.
* Compatible with Wordpress, Wordpress MU and BuddyPress.
* Will work with forced SSL logins.
* Customizable, upgrade-safe widgets.
* Redirect users to custom URLs on Login and Logout
* Redirect users with different roles to custom URLs
* shortcode and template tags available

If you have any problems with the plugins, please leave a comment on the plugin page (not on the WP forums please) or at least give feedback before giving a low rating. It's considered rude to just give low ratings and nothing reason for doing so.

If you find this plugin useful please show some love by adding a link on your site to the plugin page on our blog or digg our plugin page [http://netweblogic.com/wordpress/plugins/login-with-ajax/](http://netweblogic.com/wordpress/plugins/login-with-ajax/) thanks!

= Important information if upgrading and you have a customized widget =

If you customized the widget, two small changes were made to the default template which you should copy over if you'd like the remember password feature to work. The change requires that you add the ID attribute "LoginWithAjax_Links_Remember" to the remember password link. Also, you need to copy the new element and contents of the <form> below the first one with the ID "LoginWithAjax_Remember" and ensure you don't have another element with that ID in your template. Sorry, first and last time that will happen :)

== Changelog ==

= 1.1 =
* Fixed JavaScript for http to https support.
* Added shortcut tag login_with_ajax().

= 1.11 =
* Fixed regular expression issue.

= 1.2 =
* Fixed redirection issue.
* Added link to wp-admin profile page when logged in to default widget template.

= 1.3 =
* Fixed widget template $before_widget... variables being used with shorttag and template tag functions
* Added JSON encoding compatability for PHP4
* Fixed bad link for non root hosted sites in template
* Added forgot password widget
* Added redirect capability based on user roles
* Fixed template locating to handle child themes
* Added Shortcode

= 1.3.1 =
* Small bugfix on admin page if newly installed. Changes also made to the 1.3 tag.


== Installation ==

1. Upload this plugin to the `/wp-content/plugins/` directory and unzip it, or simply upload the zip file within your wordpress installation.

2. Activate the plugin through the 'Plugins' menu in WordPress

3. If you want login/logout redirections, go to Settings > Login With Ajax in the admin area and fill out the form.

4. Add the login with ajax widget to your sidebar, or use login_with_ajax() in your template.

5. Happy logging in!

== Notes ==

You can use the shortcode [login-with-ajax] or [lwa] and template tag login_with_ajax() :

* The only option you can add there is "is_widget=true|false". By default it's set to false, if true it uses the $before_widget/$after_widget variables.

When creating customized themes for your widget, there are a few points to consider:

* Start by copying the files in the /yourpluginpath/login-with-ajax/widget/ folder to /yourthemepath/plugins/login-with-ajax/
* If you have a child theme, you can place the customizations in the child or parent folder (you should probably want to put it in the child folder).
* If you want to customize the login-with-ajax.js javascript, you can also copy that into the same folder above.
* Unless you change the javascript, make sure you wrap your widget with an element with id="login-with-ajax" or "LoginWithAjax". If you use the $before_widget ... variables, this should be done automatically depending on your theme. I recommend you just wrap a div with id="LoginWithAjax" for fuller compatability across themes.
* To force SSL, see [http://codex.wordpress.org/Administration_Over_SSL]("this page"). The plugin will automatically detect the wordpress settings.


== Screenshots ==

1. Add a login widget to your sidebars. Widget html is fully customizable and upgrade safe since they go in your theme files.

2. Smoothen the login process via ajax, avoid screen refreshes on login failures.

3. If your login is unsuccessful, user gets notified without loading a new page!

4. Customizable login/logout redirection settings. Control where users get directed to after login or logout (applicable to normal wp-login pages too).

5. Choose what your users see once logged in.

== Frequently Asked Questions ==

How do I use SSL with this plugin?
To force SSL, see [http://codex.wordpress.org/Administration_Over_SSL]("this page"). The plugin will automatically detect the wordpress settings.