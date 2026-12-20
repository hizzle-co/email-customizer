=== WP Email Customizer – Send Beautiful HTML Emails ===
Contributors: picocodes
Tags: email customizer, email templates, html email, woocommerce, email
Requires at least: 4.7
Tested up to: 7.2
Requires PHP: 5.6
Version: 1.2.1
Stable tag: 1.2.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Donate link: https://noptin.com/products/?utm_source=wp-repo&utm_medium=donate&utm_campaign=readme

Send beautiful HTML emails in WordPress instead of plain text emails. Customize your emails to match your brand without writing a single line of code.

== Description ==

WP Email Customizer is a free WordPress plugin that automatically converts plain text WordPress emails into beautifully formatted HTML emails without writing any code.

WordPress sends emails in plain text by default. With WP Email Customizer, you can send branded HTML emails using 8 free, customizable email templates without modifying your theme, editing functions.php, or writing custom PHP code.

Customize WordPress password reset emails, new user registration emails, account notifications, and other compatible transactional emails sent through the WordPress `wp_mail()` function.

Add your logo, brand colors, fonts, header, footer, and social media links using a visual email customizer with a live preview. You can also customize WooCommerce emails to match your website's branding.

**Why use WP Email Customizer?**

* Automatically convert plain text WordPress emails to HTML.
* Send branded HTML emails without coding.
* Choose from 8 free HTML email templates.
* Customize default WordPress notification emails.
* Add your company logo, colors, and typography.
* Preview email designs before publishing.
* Customize WooCommerce email headers and footers.
* Add custom HTML and CSS for advanced email styling.

Simply install and activate WP Email Customizer, then open **Appearance > Email Customizer** to choose a template and customize your WordPress emails.

WP Email Customizer is developed by the Noptin Team and is free to use without installing Noptin.

= Brand the emails your website already sends =

* **Add your logo:** Choose a logo and set its width and height.
* **Match your brand:** Customize header, content, and footer colors, font families, text sizes, and backgrounds.
* **Control the layout:** Adjust email width, header width, and section spacing.
* **Personalize your header and footer:** Add text, links, and site information with placeholders such as `{{BLOG_NAME}}`, `{{BLOG_URL}}`, and `{{YEAR}}`.
* **Include social links:** Default headers include Facebook, Instagram, Twitter, and Bluesky icons. Edit the header HTML to use your own profile URLs.
* **Refine your design with CSS:** Add custom email CSS. The mailer converts CSS rules into inline styles for wrapped messages.

= Choose from 8 free HTML email templates =

Start with a design that fits your website, then customize its colors, fonts, logo, and footer.

* **Default:** Separate header, content, and footer sections on a light background.
* **Flat:** A white layout with left-aligned content and footer text.
* **Dark:** Dark header, content, and footer sections with light text.
* **Simple:** A colored header above a compact white email body.
* **Hero image:** A large image above the email content.
* **Newsletter:** Serif typography, a warm background, and a green header divider.
* **Ocean:** A navy header, white content area, and pale blue background.
* **Minimal:** A narrower white layout with subtle dividers.

The template picker shows visual previews. Click **Preview** on a template to open a full-size sample with lorem ipsum text in a new tab. Previewing a design leaves your current template and settings in place.

When you apply another template, WP Email Customizer saves your current changes. Returning to a template restores its saved design. Designs created before template tracking was introduced are preserved as **Previous design**.

= Style WooCommerce emails with the same design =

WP Email Customizer includes optional WooCommerce email styling. With WooCommerce active, enable **General > Style WooCommerce Emails** in the customizer to use your chosen header and footer around WooCommerce email content.

This gives your store notifications and WordPress system emails a shared visual identity. WooCommerce continues to generate the order details and message content.

= How to send HTML emails in WordPress without coding =

By default, WordPress sends plain text emails through its wp_mail() function. To automatically send branded HTML emails without writing PHP code, use the free WP Email Customizer plugin.

1. Install and activate WP Email Customizer.
2. Go to **Appearance > Email Customizer** in your WordPress dashboard.
3. Choose one of the 8 HTML email templates.
4. Customize your logo, colors, fonts, header, and footer.
5. Click **Publish** to save your email design.

Compatible WordPress emails will automatically use your selected HTML email template, including password reset emails and new user notifications.

You do not need to modify your theme, edit functions.php, or manually set the wp_mail_content_type filter.

= Which WordPress emails can you customize? =

WP Email Customizer automatically styles compatible plain text transactional emails sent through WordPress, including:

* WordPress password reset emails.
* New user registration emails.
* New account notifications.
* WordPress admin notifications sent through wp_mail().
* Compatible third-party plugin notifications.
* WooCommerce transactional emails when the WooCommerce integration is enabled.

The plugin preserves the original email content while adding a consistent HTML email design.

Existing complete HTML emails retain their original layout by default, helping avoid unnecessary changes to emails that are already styled.

= Help and support =

Use the **Report bugs** button in the customizer sidebar or [contact WP Email Customizer support](https://support.noptin.com/help/3264571567). You can also ask a question in the [WordPress.org support forum](https://wordpress.org/support/plugin/email-customizer/).

For newsletters and email marketing, see [Noptin](https://wordpress.org/plugins/newsletter-optin-box/), our separate WordPress newsletter plugin.

== Installation ==

1. In your WordPress dashboard, open **Plugins > Add New Plugin**.
2. Search for **WP Email Customizer** and choose the plugin by the **Noptin Newsletter Team**.
3. Click **Install Now**, then **Activate**.
4. Open **Appearance > Email Customizer**.
5. Click **Change Template**, preview a design, and click **Use template** to apply it.
6. Adjust your logo, colors, header, and footer, then click **Publish** to save your design.

Requirements: WordPress 4.7 or later, PHP 5.6 or later, and the PHP DOM extension. Noptin and WooCommerce are optional.

== Frequently Asked Questions ==

= How do I customize WordPress password reset emails? =

Install WP Email Customizer and open **Appearance > Email Customizer**. Choose a template, add your logo, and set your colors and footer. Publish your changes to apply the shared design to compatible WordPress notifications, including password reset emails. WordPress still generates the reset link and message text.

= Which emails does WP Email Customizer style? =

WP Email Customizer wraps compatible messages sent through WordPress's `wp_mail()` function in an HTML template. Examples include plain text password reset emails and new user notifications. Messages that already contain a complete HTML body keep their existing layout by default. WooCommerce has a separate styling option.

= Can I edit the subject or body text of individual notifications? =

The customizer controls the shared email design, header and footer text, and content displayed before the message. The subject and original message text come from WordPress or the plugin sending the notification. Use that plugin's settings or WordPress hooks to change individual notification wording.

= Is WP Email Customizer free? =

Yes. All 8 templates, live customization, full-size previews, saved template designs, and custom CSS are included in the free plugin. You can use WP Email Customizer without installing Noptin.

= Can I preview an email template before using it? =

Yes. Click **Change Template**, then **Preview** on a design. A new tab shows the template at full size with lorem ipsum sample text. Previewing does not apply the design. Click **Use template** in the picker when you are ready to switch.

= Will I lose my settings when I switch templates? =

WP Email Customizer saves your current changes before switching templates. Each template keeps its own saved design, so returning to it restores those customizations. Existing designs from before template tracking are available as **Previous design**. Settings overwritten by older plugin versions cannot be recovered by this feature.

= Does it work with WooCommerce? =

Yes. When WooCommerce is active, open **General** in WP Email Customizer and enable **Style WooCommerce Emails**. The integration replaces WooCommerce's email header and footer with your selected design while keeping WooCommerce's message content. Check the result if your store uses other email template extensions.

= Do I need HTML or CSS skills? =

You can select a template and change your logo, colors, font settings, and spacing through the customizer. Header and footer fields accept HTML for custom links and formatting. The **Additional CSS** section is available for more detailed styling.

= Can I remove the "Powered by" footer? =

Yes. Open **Footer** and edit or clear **Footer Text 2**, then publish your changes.

= Will this fix WordPress emails that are not being delivered? =

WP Email Customizer changes email presentation. Delivery still depends on your WordPress mail setup and hosting provider. If emails are missing, check your sending configuration or SMTP plugin separately.

= Will the preview look identical in every email app? =

Email apps handle fonts, CSS, images, and dark mode differently. Use the browser preview to choose a design, then check an actual notification in the email apps your audience uses.

= How do I send HTML emails in WordPress? =
WordPress sends plain text emails by default. You can send branded HTML emails automatically using WP Email Customizer, a free WordPress plugin that wraps compatible wp_mail() messages in customizable HTML email templates.

Install the plugin, go to **Appearance > Email Customizer**, choose a template, and publish your design. No PHP or HTML coding is required.

= Where can I report a bug or contribute? =

[Contact support](https://support.noptin.com/help/3264571567), use the sidebar's **Report bugs** button, or post in the [support forum](https://wordpress.org/support/plugin/email-customizer/). Developers can browse the [source code](https://github.com/hizzle-co/email-customizer/) and submit pull requests. To share your experience, [leave an honest review](https://wordpress.org/support/plugin/email-customizer/reviews/).

== Screenshots ==

1. Default email template with separate header, content, and footer sections.
2. Flat email template with a white, left-aligned layout.
3. Dark email template with light text on dark sections.
4. Simple email template with a colored header.
5. Hero image email template with an image above the message.
6. Newsletter email template with serif typography and a warm background.
7. Ocean email template with a navy header and pale blue background.
8. Minimal email template with a compact white layout.
9. Template picker for comparing designs before applying one.
10. WordPress email customizer with design controls and a live preview.

== Changelog ==

= 1.2.1 - 2026-12-20 =
* Add more email templates

= 1.2.0 - 2026-12-04 =
* Test on WordPress 7.2

= 1.1.0 - 2025-06-09 =
* Test on WordPress 6.8

= 1.0.8 - 2023-08-20 =
* Ability to set width and height of the logo - ADDED
* New installs default to site logo if no logo is set - ADDED
* Allow specifying custom font families - ADDED

= 1.0.6 - 2023-05-01 =
* Fix merge tags appearing in URLs encoded - FIXED

= 1.0.5 - 2023-01-22 =
* Add ability to style WooCommerce emails - ADDED

= 1.0.4 - 2022-07-05 =
* Empty email body when the default template is not selected - FIXED

= 1.0.3 - 2022-06-17 =
* Noptin 1.7.4 support - ADDED

= 1.0.2 - 2021-09-02 =
* Filter Noptin preview email - ADDED

= 1.0.1 - 2021-07-03 =
- Astra theme controls appear in email template customizer - FIXED.
- Add new email template.
- Only plain emails are overidden.

= 1.0.0 - 2020-11-02 =

- Initial Release.
