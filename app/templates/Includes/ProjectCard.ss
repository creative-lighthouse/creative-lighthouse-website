<%-- Kachel eines Portfolio-Eintrags (Übersicht und „Weitere Projekte“).
     Das Bild ist das Morph-Element: Beim Klick wird es zum großen Bild der Projektseite (data-vt-morph). --%>
<article class="project-card project-card--$EffectiveStatus<% if $Featured && not $Compact %> project-card--featured<% end_if %>" data-status="$EffectiveStatus" data-categories="$CategorySlugs" data-members="$MemberSlugs" data-search="$SearchText.ATT" data-id="$ID">
    <div class="project-card_inner">
        <a class="project-card_media" href="$Link" data-vt-morph tabindex="-1" aria-hidden="true">
            <% if $Featured && not $Compact %>
                <% with $CardImage(1400) %><img src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
            <% else %>
                <% with $CardImage(900) %><img src="$URL" width="$Width" height="$Height" alt="" loading="lazy" decoding="async"><% end_with %>
            <% end_if %>
            <span class="project-card_status">$StatusLabel</span>
            <% if $EffectiveStatus == "upcoming" && $BadgeDay %>
                <span class="project-card_cal"><b>$BadgeDay</b>$BadgeMonth</span>
            <% end_if %>
            <%-- Mitglieder des Kollektivs: Logo weiß unten rechts --%>
            <% if $Members %>
                <span class="project-card_members">
                    <% loop $Members %><% if $ImageLogo %>
                        <span class="project-card_member" data-name="$Title">
                            <% with $ImageLogo.FitMax(160,80) %><img class="<% if not $Up.ImageLogoIsWhite %>is-tinted<% end_if %>" src="$URL" width="$Width" height="$Height" style="width: {$Up.ImageLogoWidth}px" alt="$Up.Title"><% end_with %>
                        </span>
                    <% end_if %><% end_loop %>
                </span>
            <% end_if %>
            <% if $Logo %>
                <span class="project-card_logo"><% with $Logo.FitMax(240,160) %><img src="$URL" width="$Width" height="$Height" alt=""><% end_with %></span>
            <% end_if %>
        </a>
        <div class="project-card_body">
            <% if $DateShort || $Categories %>
                <p class="project-card_meta">
                    <% if $DateShort %><span>$DateShort</span><% end_if %>
                    <% if $Categories %><span><% loop $Categories %>$Title<% if not $IsLast %>, <% end_if %><% end_loop %></span><% end_if %>
                </p>
            <% end_if %>
            <h3 class="project-card_title"><a href="$Link">$Title</a></h3>
            <% if $Subtitle %>
                <p class="project-card_sub">$Subtitle</p>
            <% else_if $ClientName %>
                <p class="project-card_sub">$ClientLabel: $ClientName</p>
            <% end_if %>
        </div>
    </div>
</article>
