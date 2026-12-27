=== BD Address Fields for WooCommerce – District, Thana & Upazila Dropdown ===
Contributors: shofiullah
Donate link: https://buymeacoffee.com/shofiullah
Tags: bangladesh, woocommerce, checkout, district, shipping
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bangladesh district and thana dropdowns for WooCommerce checkout, in Bangla and English. Block checkout and delivery charge by thana.

== Description ==

**BD Address Fields** gives your WooCommerce checkout a **District (জেলা)** dropdown and a **Thana / Upazila (থানা / উপজেলা)** dropdown for Bangladesh. The customer picks a district, and the thana list shows only the areas inside it.

You get clean, consistent addresses instead of "mirpur", "Mirpur-10" and "মিরপুর" for the same place.

= For your customers =

* **All 64 districts and 642 thanas and upazilas**, including the metropolitan thanas of Dhaka, Chattogram, Khulna, Rajshahi, Sylhet, Gazipur, Barishal and Rangpur.
* **Bangla, English or both**: ঢাকা, Dhaka, or Dhaka (ঢাকা).
* **Search in either language** on the classic checkout. Typing "gulshan" or "গুলশান" finds the same thana.
* **Classic checkout and block checkout** are both supported.
* Works in My Account addresses and the classic cart shipping calculator.
* Returning customers keep their saved address, even when a spelling has changed.

= For your store =

* **Choose where you deliver.** Turn whole districts or single thanas off, and add areas of your own.
* **Delivery charge by district or thana.** Add the "BD area rate" shipping method, for example Dhaka 60, Savar 100, everywhere else 120, with optional free delivery above an amount.
* **The delivery charge updates as soon as the area is chosen** on the classic checkout.
* **Fewer bad orders.** Accept only thanas from the list and, if you like, only valid 01XXXXXXXXX mobile numbers. Bangla digits and +880 are understood.
* **Filter orders by district**, and get thana suggestions when you edit an order or customer.
* Change the labels and field order, or hide the postcode.

= Made to fit in =

* Addresses are always stored in English, so courier plugins and exports see one spelling. You can still show Bangla in orders and emails.
* WooCommerce's own district codes are used, so your shipping zones and old orders keep working.
* Stores that also sell abroad keep the normal WooCommerce form for other countries.
* Works with High-Performance Order Storage (HPOS).
* No external requests, no tracking and no extra database tables.

= Up-to-date locations =

The list was reviewed in December 2026 and includes the changes the government approved in 2025 and 2026, such as Mokamtala, Matamuhuri, Bhulli, Ruhia, Chandraganj, Fatikchhari North, Bangra and Dakshin Gafargaon upazilas. See "Data sources" below.

= Data sources =

* Bangla names and official upazila names: [Bangladesh GeoCode](https://github.com/nuhil/bangladesh-geocode) by Nuhil Mehdy, Copyright (c) 2014, MIT License. Names were corrected and extended for this plugin.
* Bangladesh Bureau of Statistics geocodes, through the [Bangladesh Subnational Administrative Boundaries](https://data.humdata.org/dataset/cod-ab-bgd) dataset by UN OCHA, [CC BY-IGO](https://creativecommons.org/licenses/by/3.0/igo/). Used through Bangladesh GeoCode, with changes.
* Police stations: [Bangladesh Police](https://police.portal.gov.bd/), and the lists of the [Rajshahi](https://en.wikipedia.org/wiki/Rajshahi_Metropolitan_Police) and [Barishal](https://en.wikipedia.org/wiki/Barisal_Metropolitan_Police) metropolitan police on Wikipedia.
* Changes since 2021: [Shantiganj, 2021](https://en.prothomalo.com/bangladesh/three-more-upazilas-to-be-created-govt), [Jamuna Setu thanas, April 2025](https://www.dhakatribune.com/bangladesh/nation/378203/names-of-two-police-stations-changed), [Purbachal and Matarbari thanas, January 2026](https://www.dhakatribune.com/bangladesh/government-affairs/401413/nicar-approves-proposal-to-form-two-administrative), [five upazilas, May 2026](https://en.prothomalo.com/bangladesh/wg4046vrjg), [three upazilas and Halda thana, July 2026](https://www.bssnews.net/news-flash/401550/news), [two thanas and one new name, November 2026](https://www.dhakatribune.com/bangladesh/424764/govt-approves-two-new-thanas-and-municipalities).

This plugin is not affiliated with any of these organisations.

= Credits =

This plugin is a derivative work under the GNU General Public License v2 or later.

* The original states and places approach comes from [WC City Select](https://wordpress.org/plugins/wc-city-select/).
* The first Bangladesh adaptation is [Thana/Upazila Dropdown for Woocommerce](https://github.com/immdraselkhan/Thana-Upazila-Dropdown-for-Woocommerce-Bangladesh) by Md Rasel Khan.

== Installation ==

1. Go to **Plugins > Add New**, search for "BD Address Fields" and install it.
2. Activate the plugin. The dropdowns appear on your checkout straight away.
3. Optional: open **WooCommerce > Settings > BD Address** to choose the language, delivery areas and checks.
4. Optional: open **WooCommerce > Settings > Shipping**, edit a zone and add **BD area rate** to charge by district or thana.

Bangladesh must be one of your selling locations under **WooCommerce > Settings > General**.

== Frequently Asked Questions ==

= Does it work with the block checkout? =

Yes. The thana dropdown appears in the WooCommerce Checkout block. You can turn it off under **WooCommerce > Settings > BD Address**.

= How do I show the districts and thanas in Bangla? =

Open **WooCommerce > Settings > BD Address** and set **Dropdown language** to Bangla or Both.

= Can I set a different delivery charge for each thana? =

Yes. Add the **BD area rate** method to a shipping zone and list one area per line, for example `Dhaka = 60` and `Dhaka > Savar = 100`. Areas you do not list use the default charge.

= Can I stop delivering to some areas? =

Yes. Go to **WooCommerce > Settings > BD Address > Locations**, pick a district, then turn its thanas or the whole district off.

= My area is missing. Can I add it? =

Yes, on the same Locations screen. Areas you add are kept when the plugin updates. Please also tell us in the support forum so we can add it for everyone.

= Will updating change my old orders? =

No. Orders keep the address they were placed with. Some spellings were corrected in 1.1.0, and customers' saved addresses are matched to the new names when they next check out.

= Will it work with my courier plugin? =

The district is saved in the WooCommerce state field and the thana in the city field, in English. Plugins that read those fields will receive them. If you matched thana names by hand in another plugin, check the corrected spellings in the 1.1.0 changelog.

= WooCommerce used to preselect my own district. Can I bring that back? =

Yes. Turn off **Preselected district** under **WooCommerce > Settings > BD Address**.

= Which filters can developers use? =

* `bdaf_places` changes the thana list.
* `bdaf_language` returns `en`, `bn` or `both`, for example to follow a language switcher.
* `bdaf_accept_thana` accepts or rejects a thana at checkout.
* `bdaf_override_core_states` keeps WooCommerce's own spelling of five district names.

== Screenshots ==

1. District and thana dropdowns on the classic checkout, with Bangla and English names.
2. The thana dropdown in the WooCommerce block checkout.
3. The checkout in Bangla on a phone.
4. Locations: choose where you deliver and add your own areas.
5. Delivery charge by district or thana.
6. General settings.

== Changelog ==

= 1.1.0 =
* New: thana dropdown in the WooCommerce Checkout block.
* New: district and thana names in Bangla, English or both, with search in both languages on the classic checkout.
* New: settings under WooCommerce > Settings > BD Address.
* New: turn districts and thanas on or off, and add your own areas.
* New: "BD area rate" shipping method with charges by district or thana.
* New: server-side check that the thana is in the list, and an optional mobile number check.
* New: filter orders by district, and thana suggestions when editing orders and customers.
* New: option to show Bangla names in orders and emails, change labels and field order, and hide the postcode.
* Fixed: a guest's district and thana were lost after reloading the checkout or using the cart calculator.
* Fixed: the delivery charge stayed out of date until the street address was filled in.
* Fixed: returning customers lost a saved thana that was not in the list.
* Fixed: labels, order and values changed for customers outside Bangladesh.
* Fixed: district names translated into Bangla by WooCommerce were replaced with English.
* Data: 642 thanas and upazilas, updated with the changes approved in 2025 and 2026.
* Data: added Sadar entries for Faridpur, Jashore, Rangpur, Rangamati and Sylhet, and missing thanas in Rajshahi, Barishal and Gazipur.
* Data: renamed South Sunamganj to Shantiganj, and the Bangabandhu Setu thanas to Jamuna Setu East and West.
* Data: corrected spellings such as Dhunat, Nandigram, Sariakandi, Naragati and Bhedarganj. Police suffixes such as "Model" were dropped, so "Mirpur Model" is now "Mirpur". Old names are still recognised.
* Requires WooCommerce 8.3 or later.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.0 =
Adds block checkout, Bangla names, delivery areas and charges by thana, and fixes lost addresses. Some thana spellings changed, so check any courier mapping you made by hand.
