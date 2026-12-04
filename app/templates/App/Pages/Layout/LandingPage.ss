<section class="landing" data-module="landing">
    <div class="landing_beam" aria-hidden="true"></div>
    <canvas class="particles particles--soft" data-module="particles" data-density="0.35" aria-hidden="true"></canvas>

    <header class="landing_intro container">
        <% if $Kicker %><p class="kicker" data-reveal>$Kicker</p><% end_if %>
        <h1 class="landing_title" data-split>$HeadlineHTML.RAW</h1>
        <% if $Intro %><p class="landing_text" data-reveal data-reveal-delay="0.5">$Intro</p><% end_if %>
    </header>

    <div class="portals container">
        <% loop $Areas %>
            <a href="$Link" class="portal" data-theme="$Theme" data-portal data-vt-morph>
                <span class="portal_flood" aria-hidden="true">
                    <% if $PortalImage %>
                        <img src="$PortalImage.Fill(1200,1400).URL" alt="" class="portal_image" loading="lazy">
                    <% end_if %>
                </span>
                <span class="portal_logo" data-depth="18">
                    <% if $Theme == "verein" %>
                        <% include LogoVerein ID=$ID, Label=$Title %>
                    <% else %>
                        <% include LogoCollective ID=$ID, Label=$Title %>
                    <% end_if %>
                </span>

                <span class="portal_body" data-depth="8">
                    <% if $PortalText %><span class="portal_text">$PortalText</span><% end_if %>
                    <span class="portal_cta">
                        <span>$SwitchLabel entdecken</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </span>
            </a>
        <% end_loop %>
    </div>
</section>

$ElementalArea
