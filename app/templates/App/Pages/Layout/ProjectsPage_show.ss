<%-- Projektseite (/<bereich>/projekte/<slug>), gerendert von ProjectsPageController::show --%>
<% with $Project %>
$EventSchema
<article class="project project--$EffectiveStatus">
    <header class="project_head container">
        <a class="project_back" href="$Parent.Link" data-reveal>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Alle Projekte
        </a>
        <div class="project_tags" data-reveal data-reveal-delay="0.1">
            <span class="project_status project_status--$EffectiveStatus">$StatusLabel</span>
            <% loop $Categories %><span class="project_tag">$Title</span><% end_loop %>
        </div>
        <h1 class="project_title" data-split>$Title</h1>
        <% if $Subtitle %><p class="project_subtitle" data-reveal data-reveal-delay="0.35">$Subtitle</p><% end_if %>
    </header>

    <div class="project_hero container">
        <figure class="project_frame<% if $Logo %> project_frame--logo<% end_if %>" data-vt-morph-target>
            <% with $CoverImage.ScaleMaxWidth(2200) %>
                <img src="$URL" width="$Width" height="$Height" alt="<% if not $Up.HasPlaceholderImage %>$Up.Image.Title<% end_if %>" fetchpriority="high">
            <% end_with %>
            <% if $Logo %>
                <% with $Logo.FitMax(560,360) %><img class="project_frame_logo" src="$URL" width="$Width" height="$Height" alt="Logo: $Up.Title"><% end_with %>
            <% end_if %>
        </figure>
    </div>

    <div class="project_body container">
        <div class="project_text">
            <div class="typography" data-reveal>$Description</div>

            <% if $VideoEmbedURL %>
                <div class="project_video" data-module="video" data-src="$VideoEmbedURL" data-reveal>
                    <% with $CoverImage.Fill(1600,900) %><img src="$URL" alt="" loading="lazy"><% end_with %>
                    <button type="button" class="project_video_play">
                        <span class="project_video_icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></svg></span>
                        <span class="project_video_label">Video abspielen</span>
                        <span class="project_video_note">Beim Abspielen wird eine Verbindung zu $VideoProvider hergestellt.</span>
                    </button>
                </div>
            <% end_if %>
        </div>

        <aside class="project_facts" aria-label="Eckdaten" data-reveal data-reveal-delay="0.2">
            <%-- Mitglieder des Kollektivs mit Logo (Teammitglieder werden bewusst noch nicht gezeigt) --%>
            <% if $Members %>
                <div class="project_members">
                    <p class="project_members_label">Umgesetzt von</p>
                    <ul>
                        <% loop $Members %>
                            <li>
                                <% if $URL %><a href="$URL" target="_blank" rel="noopener" title="$Title"><% else %><span title="$Title"><% end_if %>
                                    <% if $Logo %>
                                        <% with $Logo.FitMax(320,120) %><img src="$URL" width="$Width" height="$Height" alt="$Up.Title" loading="lazy"><% end_with %>
                                    <% else %>
                                        <span class="project_members_name">$Title</span>
                                    <% end_if %>
                                <% if $URL %></a><% else %></span><% end_if %>
                            </li>
                        <% end_loop %>
                    </ul>
                </div>
            <% end_if %>
            <dl>
                <% if $DateLabel %>
                    <div><dt>Datum</dt><dd><% if $StartDate %><time datetime="$StartISO">$DateLabel</time><% else %>$DateLabel<% end_if %></dd></div>
                <% end_if %>
                <% if $ClientName %>
                    <div><dt>$ClientLabel</dt><dd><% if $ClientURL %><a href="$ClientURL" target="_blank" rel="noopener">$ClientName</a><% else %>$ClientName<% end_if %></dd></div>
                <% end_if %>
                <% if $Location %>
                    <div><dt>Ort</dt><dd>$Location</dd></div>
                <% end_if %>
                <% if $Partners %>
                    <div><dt>Beteiligt</dt><dd><% loop $Partners %><% if $URL %><a href="$URL" target="_blank" rel="noopener">$Title</a><% else %>$Title<% end_if %><% if not $IsLast %>, <% end_if %><% end_loop %></dd></div>
                <% end_if %>
            </dl>
            <% if $Links %>
                <ul class="project_links">
                    <% loop $Links %>
                        <li><a href="$URL"<% if $OpenInNew %> target="_blank" rel="noopener"<% end_if %>>
                            <span>$Title</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a></li>
                    <% end_loop %>
                </ul>
            <% end_if %>
        </aside>
    </div>

    <% if $SortedGallery %>
        <section class="project_gallery container" aria-label="Galerie">
            <h2 class="project_section-title" data-reveal>Galerie</h2>
            <div class="masonry masonry--gallery" data-module="masonry gallery">
                <% loop $SortedGallery %>
                    <figure class="gallery_item">
                        <a class="gallery_link" href="$ScaleMaxWidth(2400).URL" data-gallery="project-$Up.ID" aria-label="Bild $Pos vergrößern">
                            <% with $ScaleMaxWidth(900) %><img src="$URL" width="$Width" height="$Height" alt="$Up.Title" loading="lazy" decoding="async"><% end_with %>
                        </a>
                    </figure>
                <% end_loop %>
            </div>
        </section>
    <% end_if %>

    <% if $Related %>
        <section class="project_more container" aria-label="Weitere Projekte">
            <div class="project_more_head">
                <h2 class="project_section-title" data-reveal>Weitere Projekte</h2>
                <a class="project_back" href="$Parent.Link">Alle ansehen
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </div>
            <div class="masonry masonry--related" data-module="masonry">
                <% loop $Related %><% include ProjectCard Compact=1 %><% end_loop %>
            </div>
        </section>
    <% end_if %>
</article>
<% end_with %>
