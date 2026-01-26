=== Page Auto Generator ===
Contributors:      tharushak
Tags:              page generator, auto page, csv import, dynamic pages
Tested up to:      6.7
Stable tag:        0.1.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Automatically generate WordPress pages in bulk using CSV files and predefined rules.

== Description ==

Page Auto Generator is a powerful WordPress plugin that allows you to **create multiple pages automatically** from CSV files, saving you hours of manual work. Designed for website owners, developers, and content managers, this plugin makes it easy to generate pages with **predefined layouts, parent pages, and dynamic content placeholders**. Whether you’re building product catalogs, blog posts, landing pages, or large websites, Page Auto Generator streamlines the process and ensures consistency across all your pages.

Key Features:
- Automatically generate multiple WordPress pages from CSV files
- Support for parent pages and nested page structures
- Replace placeholders with titles, content, and images for dynamic page content
- Choose from multiple page layouts to match your website design
- Fully compatible with the WordPress block editor (Gutenberg)
- Safe content sanitization to prevent broken pages or formatting issues
- Works for small blogs and large-scale websites alike

Use Cases:
Page Auto Generator is perfect for eCommerce stores, educational websites, agencies, or any project where **bulk page creation** is needed. Quickly populate your site with content, test layouts, or migrate existing data without manual duplication. By combining CSV imports with dynamic templates, you can efficiently scale your website while maintaining full control over the content.

With Page Auto Generator, **creating WordPress pages in bulk** has never been easier. Improve workflow efficiency, save time, and maintain consistency across all your website pages.

== Installation ==

1. Upload the `page-auto-generation` folder to the `/wp-content/plugins/` directory, or install the plugin directly from the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to the WordPress admin menu and click on 'Auto Page Generator' to access the plugin interface.
4. Upload a CSV file with your page titles, content, and images. You can refer to the `sample.csv` file included in the `sample-data` folder for the correct format. Make sure to **wrap all titles and content fields inside double quotes** (") to avoid issues with apostrophes or special characters. After selecting the parent page and layout, click 'Generate Pages' to automatically create your pages.

Notes:
* Requires WordPress 6.7 or higher.
* Requires PHP 7.4 or higher.
* Maximum 100 pages can be generated at once.


== Frequently Asked Questions ==

= How do I create multiple pages at once? =
Upload a properly formatted CSV file with your page titles, content, and images. Select a parent page and layout, then click 'Generate Pages'. Refer to the `sample.csv` file in the `sample-data` folder for guidance.

= Do I need to wrap my content in double quotes? =
Yes. Wrapping all titles and content fields in double quotes (") ensures that apostrophes or special characters do not break the page creation process.

= How many pages can I generate at once? =
You can generate up to 100 pages at a time.

= Why aren’t my pages being generated? =
Check that your CSV file matches the header format and all required fields are filled. Also, ensure that all content is wrapped in double quotes to prevent errors.

= Can I use templates or parent pages for generated pages? =
Yes. You can select a parent page and choose from multiple layouts to organize your pages dynamically.

= Will the generated pages be SEO-friendly? =
The plugin allows you to create clean, structured pages compatible with WordPress SEO plugins. Ensure you optimize titles, headings, and meta descriptions for best results.

= Which WordPress and PHP versions are required? =
WordPress 6.7 or higher and PHP 7.4 or higher are required for proper functionality.


== Screenshots ==

1. Auto Page Generator plugin dashboard displaying CSV upload, parent page selection, layout options, and page generation controls.
2. Plugin dashboard with a sample CSV file uploaded and validated for page creation.
3. Page generation completed successfully notification shown in the plugin dashboard.
4. Front-end view of an automatically generated page using the Image Center with Content layout.
5. Front-end view of an automatically generated page using the Cover + Content layout.
6. Front-end view of an automatically generated page using the Blog layout.
7. Front-end view of an automatically generated page using the Image Left and Content Right layout.
8. Front-end view of an automatically generated page using the Minimal Text Only layout.
 
== Changelog ==

= 0.1.0 =
* Initial release of the Page Auto Generation plugin.
* Added CSV-based automatic page creation.
* Included multiple predefined page layout options.
* Support for parent page selection during page generation.


== CSV File Format ==

The plugin uses a CSV file to generate pages automatically.  
A sample CSV file is included in the `sample-data` folder.

Important guidelines:
* The first row must contain column headers.
* All text values (titles and content) must be wrapped in double quotes.
* Special characters and long paragraphs are supported.
* Each row represents one page.

Example supported columns:
* page_title
* title1, content1
* title2, content2
* title3, content3
* title4, content4
* title5, content5
* title6, content6
* image_path

