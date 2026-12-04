<header class="header" data-module="header">
    <div class="header_inner">
        <a href="<% if $Area %>$Area.Link<% else %>$BaseHref<% end_if %>" class="header_brand">
            <% if $SiteTheme == "landing" %>
                <span class="brand-neutral">
                    <span class="brand-neutral_mark" aria-hidden="true"></span>
                    <span class="brand-neutral_text">Creative<br>Lighthouse</span>
                </span>
            <% else %>
                <%-- Ein Logo für beide Bereiche, damit es beim Wechsel morphen kann --%>
                <% include BrandLogo ID="header", Label="{$Area.Title} – zur Startseite des Bereichs" %>
            <% end_if %>
        </a>

        <% if $AreaMenu %>
            <nav class="header_nav" id="header-nav" aria-label="Hauptmenü">
                <% loop $AreaMenu %>
                    <a href="$Link" class="header_link<% if $LinkOrSection == "section" %> is-active<% end_if %>"<% if $isCurrent %> aria-current="page"<% end_if %>><span class="header_link_label">$MenuTitle</span><span class="header_link_bar" aria-hidden="true"></span></a>
                <% end_loop %>
            </nav>
        <% end_if %>

        <% if $AreaSwitch %>
            <nav class="switch<% if $Area %> has-active<% end_if %>" data-module="area-switch" aria-label="Bereich wechseln">
                <span class="switch_indicator" aria-hidden="true"></span>
                <% loop $AreaSwitch %>
                    <a href="$Link" class="switch_option<% if $Active %> is-active<% end_if %>" data-target-theme="$Theme"<% if $Active %> aria-current="true"<% end_if %>>$Title</a>
                <% end_loop %>
            </nav>
        <% end_if %>

        <% if $AreaMenu %>
            <button class="header_burger" type="button" aria-controls="header-nav" aria-expanded="false" data-toggle-menu>
                <span></span><span></span>
                <span class="sr-only">Menü</span>
            </button>
        <% end_if %>
    </div>
</header>
