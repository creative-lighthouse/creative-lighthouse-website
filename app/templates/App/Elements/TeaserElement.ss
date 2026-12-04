<div class="section section--teaser">
    <div class="section_content container">
        <% if $ShowTitle %>
            <h2 class="section_title" data-split>$Title</h2>
        <% end_if %>
        <% if $Text %><div class="section_intro typography">$Text</div><% end_if %>

        <div class="teaser_grid">
            <% loop $Teaser %>
                <article class="teaser_card" data-animate-item data-tilt<% if $Button %> data-vt-morph<% end_if %>>
                    <div class="teaser_media">
                        <% if $Image %>
                            <img src="$Image.Fill(800,600).URL" alt="$Image.Title" loading="lazy">
                        <% else %>
                            <span class="teaser_number">0$Pos</span>
                        <% end_if %>
                    </div>
                    <div class="teaser_body">
                        <h3 class="teaser_title">$Title</h3>
                        <div class="typography">$Content</div>
                        <% if $Button %>
                            <% include Button Link=$Button, Variant="ghost" %>
                        <% end_if %>
                    </div>
                </article>
            <% end_loop %>
        </div>
    </div>
</div>
