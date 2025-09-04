# NordicPosters RSS Bridge
A custom PHP bridge for RSS-Bridge that turns the latest 200 posters from nordicposters.se into a feed suitable for RSS readers like Miniflux.

## Features

- Fetches up to 200 of the most recent movie posters
- Outputs standard RSS/Atom/HTML/JSON feeds
- Designed for use with [Miniflux](https://miniflux.app/) or any modern RSS reader

## Installation

1. Download or copy the `NordicPostersBridge.php` file into your RSS-Bridge instance:

```bash
rss-bridge/
└── bridges/
    └── NordicPostersBridge.php
```

2. (Optional) If you're using a whitelist:
- Add the bridge class name to your `whitelist.txt` file:

  ```
  NordicPostersBridge
  ```

3. Restart or reload your RSS-Bridge instance if required.

## Usage

Once installed, access the bridge via a URL like:

https://yourdomain.tld/?action=display&bridge=NordicPostersBridge&format=Atom


Available formats: `HTML`, `Atom`, `Mrss`, `Json`, etc.

## Requirements

- [RSS-Bridge](https://github.com/RSS-Bridge/rss-bridge) installed and configured
- PHP 7.4 or newer
- Standard PHP extensions (required by RSS-Bridge):
  - libxml
  - curl
  - mbstring

## Development Notes

This is a standalone PHP file built using the [RSS-Bridge Bridge API](https://rss-bridge.github.io/rss-bridge/Bridge_API/index.html).  

Feel free to modify or extend it for other similar websites.

## License

This project is licensed under the MIT License.

## Maintainer

Maintained by [@jlindqv](https://github.com/jlindqv).  
For questions or contributions, please open an issue on GitHub.
