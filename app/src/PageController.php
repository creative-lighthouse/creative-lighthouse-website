<?php

namespace {

    use SilverStripe\CMS\Controllers\ContentController;
    use SilverStripe\SiteConfig\SiteConfig;

    /**
 * Class \PageController
 *
 * @property \Page $dataRecord
 * @method \Page data()
 * @mixin \Page
 */
    class PageController extends ContentController
    {
        /**
         * An array of actions that can be accessed via a request. Each array element should be an action name, and the
         * permissions or conditions required to allow the user to access it.
         *
         * <code>
         * [
         *     'action', // anyone can access this action
         *     'action' => true, // same as above
         *     'action' => 'ADMIN', // you must have ADMIN permissions to access this action
         *     'action' => '->checkAction' // you can only access this action if $this->checkAction() returns true
         * ];
         * </code>
         *
         * @var array
         */
        private static $allowed_actions = [];

        #[Override]
        protected function init()
        {
            parent::init();

            // Beta: vor Suchmaschinen verbergen (Einstellung im CMS unter Settings, siehe SiteConfigExtension)
            if (SiteConfig::current_site_config()->NoIndex) {
                $this->getResponse()->addHeader('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        /**
         * Seite wird in der CMS-Vorschau angezeigt (iframe im Split-/Vorschau-Modus).
         * Dort sind die Seitenwechsel-Übergänge abgeschaltet, siehe Page.ss.
         */
        public function IsCMSPreview(): bool
        {
            return (bool) $this->getRequest()->getVar('CMSPreview');
        }
    }
}
