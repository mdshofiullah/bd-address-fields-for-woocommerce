# BD Address Fields for WooCommerce

District and Thana/Upazila dropdowns for WooCommerce in Bangladesh, in Bangla and English.

- 64 districts and 642 thanas and upazilas, reviewed December 2026
- Classic checkout, block checkout, My Account and the classic cart calculator
- Choose delivery areas, add your own, and charge by district or thana
- Addresses are stored in English, with WooCommerce's own district codes

Install it from [WordPress.org](https://wordpress.org/plugins/bd-address-fields-for-woocommerce/). Settings are under **WooCommerce > Settings > BD Address**.

## Filters

| Filter | Purpose |
|---|---|
| `bdaf_places` | Change the thana list: `code => ( English => Bangla )` |
| `bdaf_language` | Return `en`, `bn` or `both` |
| `bdaf_accept_thana` | Accept or reject a thana at checkout |
| `bdaf_override_core_states` | Return `false` to keep WooCommerce's spelling of five districts |
| `bdaf_clear_prefilled_address` | Return `false` to keep WooCommerce's guessed district |

```php
add_filter( 'bdaf_places', function ( $places ) {
	$places['BD-13']['Bashundhara R/A'] = 'বসুন্ধরা আ/এ';

	return $places;
} );
```

## Location data

- `states/bd.php`: districts
- `places/bd.php`: thanas and upazilas
- `places/bd-aliases.php`: earlier and alternative spellings

Sources and licences are listed in [readme.txt](readme.txt) under "Data sources". Corrections are welcome as issues or pull requests. Please include a link to a source.

## Credits

Derived from [WC City Select](https://wordpress.org/plugins/wc-city-select/) and the [Bangladesh adaptation](https://github.com/immdraselkhan/Thana-Upazila-Dropdown-for-Woocommerce-Bangladesh) by Md Rasel Khan. Bangla names are based on [Bangladesh GeoCode](https://github.com/nuhil/bangladesh-geocode) by Nuhil Mehdy (MIT).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
