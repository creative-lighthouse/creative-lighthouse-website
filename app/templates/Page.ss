<!doctype html>
<html lang="de">
    <head>
        <% base_tag %>
        $MetaTags(false)
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <% if $SiteConfig.NoIndex %><meta name="robots" content="noindex, nofollow"><% end_if %>
        <title><% if not $Area %>$SiteConfig.Title<% else_if $Area.ID == $ID %>$Title<% else %>$Title – $Area.Title<% end_if %></title>
        <meta name="theme-color" content="<% if $SiteTheme == "collective" %>#A80D62<% else_if $SiteTheme == "verein" %>#02465B<% else %>#F4F2EE<% end_if %>">

        <% if $IsCMSPreview %>
        <%-- CMS-Vorschau (iframe im Split-Modus): keine Seitenwechsel-Übergänge und kein Prefetch.
             Cross-Document View Transitions im iframe bringen Chrome zum Absturz (STATUS_BREAKPOINT) –
             und weil Vorschau und CMS im selben Prozess laufen, stürzt dabei das ganze Backend ab. --%>
        <% else %>
            <%-- Inhalte werden erst ausgeblendet, wenn JS läuft (Fallback nach 3 s). Dazu die Seitenwechsel-Logik. --%>
            <% include ViewTransitionScript %>

            <%-- Links beim Darüberfahren vorab laden: Seitenwechsel und Übergänge starten schneller --%>
            <script type="speculationrules">
                {"prefetch": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"href_matches": "/admin/*"}}, {"not": {"href_matches": "/Security/*"}}]}, "eagerness": "moderate"}]}
            </script>
        <% end_if %>

        $ViteClient.RAW
        <link rel="stylesheet" href="$Vite("app/client/src/scss/main.scss")">
        <% if $IsCMSPreview %><style>@view-transition { navigation: none; }</style><% end_if %>

        <meta name="twitter:card" content="summary" />
        <meta name="twitter:title" content="{$Title} - {$SiteConfig.Title}" />
        <meta name="twitter:image" content="<% if $OgImage %>$OgImage<% else %>app/client/images/SocialImage.png<% end_if %>" />
        <meta property="og:type" content="website" />
        <meta property="og:title" content="{$Title} - {$SiteConfig.Title}" />
        <meta property="og:site_name" content="{$SiteConfig.Title}" />
        <meta property="og:url" content="<% if $OgURL %>$OgURL<% else %>$AbsoluteLink<% end_if %>" />
        <meta property="og:image" content="<% if $OgImage %>$OgImage<% else %>app/client/images/SocialImage.png<% end_if %>" />

        <link rel="icon" href="favicon.ico" sizes="any" />
        <link rel="icon" type="image/svg+xml" href="_resources/app/client/icons/cl_logo.svg" />
        <link rel="icon" type="image/png" sizes="32x32" href="_resources/app/client/icons/favicon_32.png" />
        <link rel="icon" type="image/png" sizes="16x16" href="_resources/app/client/icons/favicon_16.png" />
        <link rel="apple-touch-icon" sizes="180x180" href="_resources/app/client/icons/apple_touch_icon_180.png" />
    </head>
    <body data-theme="$SiteTheme" class="theme--$SiteTheme">
        <a class="skiplink" href="#main">Zum Inhalt springen</a>
        <% include Header %>
        <main id="main" class="main">
            $Layout
        </main>
        <% include Footer %>
        <script type="module" src="$Vite("app/client/src/js/main.js")"></script>
    </body>
</html>
