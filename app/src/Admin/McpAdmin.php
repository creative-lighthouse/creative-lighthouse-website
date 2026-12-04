<?php

namespace App\Admin;

use Override;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Control\Director;
use SilverStripe\Core\Environment;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\HiddenField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Security;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * CMS → „Claude-Zugang“ (nur Administratoren): Token für den MCP-Server (/_mcp) erzeugen oder widerrufen.
 *
 * Gespeichert wird nur der SHA-256-Hash (SiteConfig.McpTokenHash). Der Token selbst wird genau einmal angezeigt –
 * zusammen mit dem fertigen Befehl für Claude Code. Ein neuer Token ersetzt den alten.
 * Zusätzlich funktioniert weiterhin ein CL_MCP_TOKEN aus der .env (z. B. lokal).
 *
 */
class McpAdmin extends LeftAndMain
{
    private const SESSION_KEY = 'McpAdmin.NewToken';

    private static $url_segment = 'claude';
    private static $menu_title = 'Claude-Zugang';
    private static $menu_icon_class = 'font-icon-cog';
    private static $menu_priority = -10;
    private static $required_permission_codes = 'ADMIN';

    private static $allowed_actions = ['EditForm'];

    #[Override]
    public function getEditForm($id = null, $fields = null)
    {
        $config = SiteConfig::current_site_config();
        $endpoint = Director::absoluteURL('/_mcp');

        // Frisch erzeugter Token: genau einmal anzeigen
        $session = $this->getRequest()->getSession();
        $newToken = $session->get(self::SESSION_KEY);
        $session->clear(self::SESSION_KEY);

        $html = '<div class="mcp-admin" style="max-width: 760px">'
            . '<p>Über diesen Zugang kann <strong>Claude</strong> (z. B. Claude Code) Inhalte von anderen Websites ins Portfolio übernehmen '
            . 'und Teammitglieder sowie Mitglieder des Kollektivs pflegen. Portfolio-Einträge landen als Entwurf, gelöscht wird nichts.</p>';

        if ($newToken) {
            $command = 'claude mcp add --transport http --scope local creative-lighthouse ' . $endpoint
                . ' --header "Authorization: Bearer ' . $newToken . '"';
            $html .= '<div class="alert alert-success"><p><strong>Neuer Token – nur jetzt sichtbar, bitte gleich kopieren:</strong></p>'
                . $this->copyBox($newToken)
                . '<p style="margin-top:1rem">Befehl für Claude Code (im Projektordner ausführen; ist der Zugang dort schon eingerichtet, '
                . 'vorher <code>claude mcp remove creative-lighthouse</code>):</p>'
                . $this->copyBox($command)
                . '</div>';
        }

        if ($config->McpTokenHash) {
            $created = $config->dbObject('McpTokenCreated')->Format('dd.MM.y, HH:mm');
            $html .= '<p class="alert alert-info">Ein Token ist aktiv – erzeugt am ' . htmlspecialchars($created) . ' Uhr'
                . ($config->McpTokenCreatedBy ? ' von ' . htmlspecialchars($config->McpTokenCreatedBy) : '') . '. '
                . 'Ein neuer Token ersetzt ihn; bisherige Einrichtungen funktionieren dann nicht mehr.</p>';
        } else {
            $html .= '<p class="alert alert-warning">Es ist noch kein Token aktiv.</p>';
        }
        if (Environment::getEnv('CL_MCP_TOKEN')) {
            $html .= '<p class="text-muted">Zusätzlich ist ein Token in der .env dieses Servers hinterlegt (CL_MCP_TOKEN). '
                . 'Er gilt unabhängig von dieser Seite.</p>';
        }
        $html .= '<p class="text-muted">Adresse des Servers: <code>' . htmlspecialchars($endpoint) . '</code></p></div>';

        $actions = FieldList::create(
            FormAction::create('doGenerate', $config->McpTokenHash ? 'Neuen Token erzeugen' : 'Token erzeugen')
                ->addExtraClass('btn-primary font-icon-key')
                ->setUseButtonTag(true),
        );
        if ($config->McpTokenHash) {
            $actions->push(FormAction::create('doRevoke', 'Token widerrufen')
                ->addExtraClass('btn-outline-danger font-icon-cancel')
                ->setUseButtonTag(true));
        }

        $form = Form::create(
            $this,
            'EditForm',
            FieldList::create(LiteralField::create('McpInfo', $html), HiddenField::create('ID')),
            $actions,
        );
        $form->addExtraClass('cms-edit-form fill-height flexbox-area-grow');
        $form->setHTMLID('Form_EditForm');
        $form->setTemplate($this->getTemplatesWithSuffix('_EditForm'));
        $form->setAttribute('data-pjax-fragment', 'CurrentForm');
        $form->getValidator()?->setForm($form);

        return $form;
    }

    public function doGenerate(array $data, Form $form)
    {
        $token = bin2hex(random_bytes(32));
        $config = SiteConfig::current_site_config();
        $config->McpTokenHash = hash('sha256', $token);
        $config->McpTokenCreated = DBDatetime::now()->Rfc2822();
        $config->McpTokenCreatedBy = (string) Security::getCurrentUser()?->getName();
        $config->write();

        $this->getRequest()->getSession()->set(self::SESSION_KEY, $token);
        $this->getResponse()->addHeader('X-Status', rawurlencode('Neuer Token erzeugt'));
        return $this->getResponseNegotiator()->respond($this->getRequest());
    }

    public function doRevoke(array $data, Form $form)
    {
        $config = SiteConfig::current_site_config();
        $config->McpTokenHash = null;
        $config->McpTokenCreated = null;
        $config->McpTokenCreatedBy = null;
        $config->write();

        $this->getResponse()->addHeader('X-Status', rawurlencode('Token widerrufen'));
        return $this->getResponseNegotiator()->respond($this->getRequest());
    }

    private function copyBox(string $text): string
    {
        $id = 'mcp-copy-' . substr(md5($text), 0, 8);
        return '<div style="display:flex;gap:.5rem;align-items:flex-start">'
            . '<textarea id="' . $id . '" readonly rows="' . (strlen($text) > 80 ? 3 : 1) . '" class="form-control" '
            . 'style="font-family:monospace;font-size:13px;resize:none" onclick="this.select()">' . htmlspecialchars($text) . '</textarea>'
            . '<button type="button" class="btn btn-outline-secondary font-icon-page-multiple" '
            . 'onclick="navigator.clipboard.writeText(document.getElementById(\'' . $id . '\').value);this.textContent=\'Kopiert\'">Kopieren</button>'
            . '</div>';
    }
}
