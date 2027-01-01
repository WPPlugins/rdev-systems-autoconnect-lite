=== RdeV-Systems AutoConnect Lite ===
Contributors: autoflow
Tags: car dealer, car dealership, car listing, vehicles, inventory
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Car dealer plugin: show new and used cars with photos, a vehicle inventory page and a listing for every car.

== Description ==

RdeV-Systems AutoConnect Lite is for car dealers who want to show their cars on their own WordPress website. You add each vehicle yourself. The plugin makes a vehicle inventory page (your stock overview) and a car listing page for every vehicle.

Use it as a simple car listing plugin for a car dealership: show used cars, new cars and other vehicles for sale, mark them as reserved or sold, and let visitors call or e-mail you.

It works with any theme. You do not need a page builder.

= What you can do =

* Add as many vehicles as you like.
* Enter make, model, version, price, year, mileage, fuel, transmission, power, body type, colour, doors and a description.
* Add photos and drag them in the right order. The first photo is the main photo.
* Mark a vehicle as reserved or sold.
* Show your stock with the "Vehicle stock" block or the shortcode `[autoflow_voorraad]`.
* Show call and e-mail buttons on every vehicle page.
* Choose a style: follow the colours and fonts of your theme, or use the dark style with orange accents.

= Shortcode =

`[autoflow_voorraad per_pagina="12" kolommen="3"]`

* `per_pagina`: vehicles per page.
* `kolommen`: number of columns, from 1 to 4.
* `paginering`: `ja` or `nee`. With `nee` only the newest vehicles are shown, without page numbers. Useful on a homepage. The block has the same option.

= Privacy =

The plugin does not connect to other services and does not track you or your visitors.

= Font =

The dark style uses the font Michroma (Copyright 2011 The Michroma Project Authors), licensed under the SIL Open Font License 1.1. The font files are part of the plugin and are loaded from your own website.

= AutoFlow Connect Pro =

AutoFlow Connect Pro is a separate, paid plugin from the same developer. It imports vehicles automatically from Dutch stock systems through doorlinkenvoorraad.nl or Hexon, and adds search filters, details by Dutch licence plate and Elementor support. Pro uses the same vehicles, so what you add in Lite stays when you switch.

More information: [autoflowconnect.nl](https://autoflowconnect.nl/)

== Installation ==

1. Install and activate the plugin.
2. Go to Vehicles > Settings and click "Create stock page".
3. Choose a style and fill in your phone number and e-mail address on the same page.
4. Go to Vehicles > Add vehicle and add your first car.
5. Add the stock page to your menu.

== Frequently Asked Questions ==

= Is there a limit on the number of vehicles? =

No.

= Do I need Elementor? =

No. The plugin works with the standard WordPress editor and with any theme.

= Can Lite import vehicles from my stock system? =

No. In Lite you add vehicles by hand. Automatic import is part of AutoFlow Connect Pro.

= What happens to my vehicles when I remove the plugin? =

Your vehicles and photos stay in the database. Only the settings of the plugin are removed. If you want to remove the vehicles too, delete them before you remove the plugin.

= What happens when I switch to Pro? =

Pro takes over from Lite and uses the same vehicles, photos and page addresses.

A vehicle that you added by hand and that is also in your stock system will be on your website twice after the first import. Delete the one you added by hand.

== Screenshots ==

1. The stock overview on the website, with reserved and sold labels.
2. The page of a vehicle, with photos, details and contact buttons.
3. Add or edit a vehicle and its photos.
4. All your vehicles in the WordPress admin.
5. Settings: the stock page, the style and the contact buttons.
6. The page of a vehicle in the dark style.

== Changelog ==

= 2.0.2 =
* Vehicle page: the photos are now shown at the top.
* Vehicle page: details are no longer listed twice.

= 2.0.1 =
* First public release.
