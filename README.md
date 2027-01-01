# Amr – Slider

A lightweight, performance-oriented image slider. Add slides as **desktop/mobile image
pairs** and display them as a **Gutenberg block** or a **shortcode**.

- **Plugin slug:** `amr-slider`
- **Text domain:** `amr-slider`
- **Version:** 0.1.0
- **License:** GPL v2 or later

## Features

- **Slider → Slides** admin (custom post type) — each slide holds a desktop image and a
  mobile image, grouped into a **Slider** term.
- Height follows the image dimensions (no fixed aspect box).
- Same options available to the block and the shortcode.

## Gutenberg block

- Block name: **`amr/slider`** ("Image Slider"), category **Media**.
- Attributes: `sliderId`, `arrows`, `dots`, `autoplay`, `pause`, `interval`, `loop`.

## Shortcode

```
[amr_slider group="my-slider" arrows="1" dots="1" autoplay="0" pause="1" interval="5000" loop="1" class=""]
```

| Attribute | Default | Description |
| --- | --- | --- |
| `group` / `id` | *(all slides)* | Slider slug or term ID to show |
| `arrows` | `1` | Show previous/next arrows |
| `dots` | `1` | Show pagination dots |
| `autoplay` | `0` | Auto-advance slides |
| `pause` | `1` | Show the play/pause button |
| `interval` | `5000` | Autoplay delay (ms) |
| `loop` | `1` | Loop slides |
| `class` | — | Extra CSS class on the wrapper |

## Requirements

- WordPress 6.3 or newer
- PHP 7.4 or newer

## Installation

1. Copy the `amr-slider` folder into `wp-content/plugins/`.
2. Activate **Amr - Slider** from the WordPress **Plugins** screen.
3. Add slides under **Slider → Slides**, then insert the **Image Slider** block or the
   `[amr_slider]` shortcode.

## License

GNU General Public License v2 or later.
