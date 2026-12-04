<div class="section section--textimage $Highlight $Variant $ImgWidth">
    <div class="section_content container">
        <div class="textimage_media">
            <div class="textimage_frame">
                <% if $Image %>
                    <img src="$Image.ScaleWidth(1400).URL" alt="$Image.Title" class="textimage_image" data-parallax="0.2" loading="lazy">
                <% else %>
                    <span class="textimage_placeholder" aria-hidden="true"></span>
                <% end_if %>
            </div>
        </div>

        <div class="textimage_text">
            <% if $ShowTitle %>
                <h2 class="section_title" data-split>$Title</h2>
            <% end_if %>
            <div class="typography">$Text</div>
            <% if $Button %>
                <% include Button Link=$Button %>
            <% end_if %>
        </div>
    </div>
</div>
