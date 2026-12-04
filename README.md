# Standard Silverstripe Template
with Vite, SCSS and more

## Requirements
- PHP 8.4 (or DDEV, see `.ddev/config.yaml`)
- Node.js 20.19+ / 22+ (required by Vite 8)

## Installation
1. Clone this repo
2. Change `.env.example` to `.env` and change the values to your needs
3. Run `yarn`
4. Run `composer install`
5. Run `yarn dev` to start the dev server

With DDEV, `ddev start` runs `yarn`, `yarn build`, `composer install` and `sake dev/build` automatically.

## Build
Run `yarn build` to build the project. The build artifacts will be stored in the `dist/` directory.

## Credits
- [Silverstripe](https://silverstripe.org/)
- [Vite](https://vitejs.dev/)

## Installed Modules
- [silverstripe/recipe-cms](https://github.com/silverstripe/recipe-cms) (Silverstripe CMS 6)
- [dnadesign/silverstripe-elemental](https://github.com/silverstripe/silverstripe-elemental)
- [silverstripe/linkfield](https://github.com/silverstripe/silverstripe-linkfield)
- [symbiote/silverstripe-gridfieldextensions](https://github.com/symbiote/silverstripe-gridfieldextensions)
- [atwx/silverstripe-vitehelper](https://github.com/atwx/silverstripe-vitehelper)
- [atwx/silverstripe-projectinfo](https://github.com/atwx/silverstripe-projectinfo)
- [stevenpaw/silverstripe-cms-backend-theme](https://github.com/StevenPaw/silverstripe-cms-backend-theme) – CMS theme, configured in `app/_config/cmstheme.yml`
- [stevenpaw/stevens-silverstripe-icons](https://github.com/StevenPaw/stevens-silverstripe-icons) – icons for elements, pages and admins (`sp-icon-*`)

### Dev tools
- `composer lint` / `composer fix` – PHP_CodeSniffer
- `composer phpstan` – PHPStan with silverstan
- `composer rector` / `composer rector-dry` – Rector with Silverstripe rules
- silverleague/ideannotator – generates DataObject docblocks on dev/build

## Recommended Modules
| Module                                              | Description                                                     |
|--|--|
| undefinedoffset/sortablegridfield                   | A GridField extension for sortable GridFields                   |
| colymba/gridfield-bulk-editing-tools                | A Gridfield extension to allow bulk editing tools               |
| jonom/focuspoint                                    | A Image Extension to scale images into focus point based crops  |
| symbiote/silverstripe-grouped-cms-menu              | Group CMS menu items into a nested menu structure               |
| purplespider/silverstripe-basic-gallery-extension   | A simple gallery module for uploading many images to a page     |
