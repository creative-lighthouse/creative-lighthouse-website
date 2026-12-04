<section class="hero hero--$Height hero--bg-$Background" data-module="hero" data-vt-morph-target>
    <div class="hero_media" aria-hidden="true">
        <% if $Background == "scene" %>
            <div class="hero_scene"><% include LighthouseScene ID=$ID %></div>
        <% else %>
        <% if $Image %>
            <img src="$Image.Fill(2400,1500).URL" alt="" class="hero_image" data-parallax="0.35">
        <% end_if %>
        <div class="hero_mesh" data-float="-0.4">
            <span class="hero_blob hero_blob--1"></span>
            <span class="hero_blob hero_blob--2"></span>
            <span class="hero_blob hero_blob--3"></span>
        </div>
        <% end_if %>
    </div>

    <div class="hero_content container" data-float="0.25">
        <% if $Kicker %><p class="kicker" data-reveal>$Kicker</p><% end_if %>
        <% if $ShowTitle %>
            <h1 class="hero_title" data-split><% loop $TitleLines %><span class="line"><% loop $Words %><span class="word"><span class="word_inner">$Word</span></span> <% end_loop %></span><% end_loop %></h1>
        <% end_if %>
        <% if $Subline %><p class="hero_subline" data-reveal data-reveal-delay="0.45">$Subline</p><% end_if %>
        <% if $Button %>
            <div class="hero_actions" data-reveal data-reveal-delay="0.6">
                <% include Button Link=$Button, Variant="light" %>
            </div>
        <% end_if %>
    </div>

    <% if $Height == "full" %>
        <a href="#main" class="hero_scroll" aria-label="Weiter nach unten" data-scroll-next><span></span></a>
    <% end_if %>
</section>
