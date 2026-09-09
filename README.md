# BD Address Fields for WooCommerce

District and Thana/Upazila dropdowns for the WooCommerce checkout in
Bangladesh. Pick a district and the thana list filters to that district only.

Covers all 64 districts and 620 thanas and upazilas, including the
metropolitan police thanas for Dhaka, Chattogram, Khulna, Rajshahi, Sylhet,
Gazipur, Narayanganj, Barishal and Rangpur — so a customer in Mirpur, Uttara
or Panchlaish can select the area they actually live in, not the nearest rural
upazila.

## Why this exists

Most Bangladeshi stores leave the checkout city field as free text.
Customers spell their thana differently every time, delivery staff guess, and
couriers reject addresses they cannot match.

## Features

- 64 districts using the official English spellings adopted in 2018
  (Chattogram, Cumilla, Barishal, Jashore, Bogura).
- 620 thanas and upazilas, grouped by district.
- District codes match the `BD-xx` codes WooCommerce core already uses, so
  existing shipping zones and saved orders keep resolving.
- Nothing is preselected. Districts WooCommerce would otherwise prefill from
  the shop base address or IP geolocation are cleared, while a customer's own
  saved address is preserved.
- Works on the checkout, My Account addresses, and the cart shipping
  calculator.
- Declares WooCommerce HPOS and Cart/Checkout Blocks compatibility.
- No database tables, no settings page, no admin bloat. Data ships as plain
  PHP arrays, so the checkout runs no extra queries.

## Installation

Download the latest release ZIP, then in WordPress go to
**Plugins → Add New → Upload Plugin**.

Make sure Bangladesh is enabled under **WooCommerce → Settings → General →
Selling location(s)**. There is nothing to configure.

## Filters

Keep WooCommerce's guessed district instead of clearing it:

```php
add_filter( 'bdaf_clear_prefilled_address', '__return_false' );
```

Keep WooCommerce core's district labels instead of the corrected spellings:

```php
add_filter( 'bdaf_override_core_states', '__return_false' );
```

## Correcting or adding a thana

Thana data lives in `places/bd.php`, keyed by the district codes in
`states/bd.php`. Edit the array for the relevant district and open a pull
request so the fix reaches everyone.

## Development

Coding standards are checked with PHP_CodeSniffer and the WordPress
standards:

```bash
phpcs --standard=WordPress --extensions=php .
```

## Credits

A derivative work distributed under the GNU General Public License v2 or
later:

- The states/places architecture and cascading select script come from
  [WC City Select](https://wordpress.org/plugins/wc-city-select/).
- The Bangladesh adaptation, *Thana/Upazila Dropdown for Woocommerce
  [Bangladesh]*, is by
  [Md Rasel Khan](https://github.com/immdraselkhan/Thana-Upazila-Dropdown-for-Woocommerce-Bangladesh).

District and thana names cross-checked against the Dhaka Metropolitan Police
station directory and public Bangladesh administrative division records.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
