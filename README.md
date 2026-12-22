# TZ Portfolio modules

Extra site modules for **TZ Portfolio 5** (`com_tz_portfolio`), for Joomla 5 and 6 (PHP 8.1+).
Each folder is one module: zip the folder and install it with **System → Install → Extensions**.

| Module | What it shows | Replaces (TZ Portfolio+) |
| --- | --- | --- |
| `mod_tz_portfolio_articles` | A simple list of articles (media, title, meta, intro text). | `mod_tz_portfolio_plus_articles` (layout *default*). For the *portfolio* grid layout use the core module `mod_tz_portfolio`. |
| `mod_tz_portfolio_carousel` | Articles in a touch carousel (no jQuery, no Owl Carousel). | `mod_tz_portfolio_plus_carousel` |
| `mod_tz_portfolio_flex_grid` | Image gallery: grid (styles 1–5), vertical or horizontal masonry, with filter and lightbox. | `mod_tz_flex_grid` |
| `mod_tz_portfolio_infinite_carousel` | Rows of articles that fade in turn, with lightbox. | `mod_tz_infinite_carousel` |
| `mod_tz_portfolio_single_article` | One article, rendered with the Layout Builder of a TZ Portfolio layout. | `mod_tz_portfolio_plus_single_article` |
| `mod_tz_portfolio_map` | Projects on an OpenStreetMap map, with a filter by category. Needs the extra field add-on Location. | |
| `mod_tz_portfolio_testimonials` | Testimonials of the add-on Testimonials (needed), as a grid or carousel, with a link to the project. | |

## Notes

- The modules need TZ Portfolio 5 with its add-ons. Add-on output in a module (vote, media, extra fields…)
  uses the layout the add-on has for `mod_tz_portfolio`, so add-ons don't need a layout for every module.
  A module can still bring its own layout in `tmpl/ado_<group>_<name>/`.
- Settings of the old modules are not copied: after you install a module, create a new module instance,
  set it up, and unpublish or remove the old TZ Portfolio+ module. **TZ Portfolio → Migrate** lists the old
  modules on your site with the module that replaces each one.
- All markup uses the `tp-` classes of TZ Portfolio 5 (no UIkit or Bootstrap needed).
